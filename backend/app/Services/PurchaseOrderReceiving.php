<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDelivery;
use App\Models\PurchaseOrderDeliveryItem;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Stock coming in on a purchase order, one delivery at a time (ICTU
 * suggestions #6: partial deliveries with notes, and the current price).
 *
 * - receive(): one delivery. Each line's quantity goes onto the shelf, and the
 *   unit price paid becomes the line's price for the rest of the order and the
 *   item's current cost: a material's or texture's cost per unit, or this
 *   supplier's cost for a product (never its selling price). The PO is
 *   partially_delivered until every line is in, then delivered.
 * - receiveRest(): everything still to come, at the lines' prices: what
 *   "Delivered" did in one step before deliveries were recorded.
 * - close(): the rest isn't coming, so the PO is delivered with what arrived.
 * - undo(): what came in goes back off the shelf, for a PO moved back before
 *   delivery or cancelled from there.
 *
 * Raw materials come in and go out through RawMaterialStockService, so the
 * Usage Log shows each delivery (Received) and each undo (Reversal).
 *
 * Admin and Staff PurchaseOrderController both come through here.
 */
class PurchaseOrderReceiving
{
    public function __construct(
        private ProductStockService $products,
        private RawMaterialStockService $materials,
    ) {}

    /**
     * @param  array<int, array{quantity: float|int, unit_cost: float|int}>  $lines
     *         keyed by purchase_order_item_id, only the lines that came
     */
    public function receive(PurchaseOrder $po, array $lines, ?string $note, ?User $by): PurchaseOrderDelivery
    {
        return DB::transaction(function () use ($po, $lines, $note, $by) {
            $po->load('items.product', 'items.productVariant', 'items.rawMaterial', 'items.texture');

            $delivery = PurchaseOrderDelivery::create([
                'purchase_order_id' => $po->purchase_order_id,
                'received_by' => $by?->id,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            ]);

            $ledger = ['user_id' => $by?->id, 'note' => "Delivery on {$po->po_number}"];

            foreach ($po->items as $item) {
                $line = $lines[$item->purchase_order_item_id] ?? null;

                if ($line === null || $line['quantity'] <= 0) {
                    continue;
                }

                $quantity = $item->countsWhole() ? (int) $line['quantity'] : round((float) $line['quantity'], 2);
                $price = round((float) $line['unit_cost'], 2);

                $delivery->items()->create([
                    'purchase_order_item_id' => $item->purchase_order_item_id,
                    'quantity' => $quantity,
                    'unit_cost' => $price,
                ]);

                $this->stockIn($item, $quantity, $ledger);
                $this->keepPrice($po, $item, $price);
            }

            $this->settle($po, fn (PurchaseOrder $po) => $po->isFullyReceived() ? 'delivered' : 'partially_delivered');

            return $delivery;
        });
    }

    /**
     * Everything still to come, in one delivery at the lines' prices. Null
     * when nothing was left; the PO is delivered either way.
     */
    public function receiveRest(PurchaseOrder $po, ?User $by): ?PurchaseOrderDelivery
    {
        $po->load('items', 'deliveries.items');

        $lines = [];

        foreach ($po->items as $item) {
            $remaining = $po->remainingOf($item);

            if ($remaining > 0) {
                $lines[$item->purchase_order_item_id] = ['quantity' => $remaining, 'unit_cost' => (float) $item->cost];
            }
        }

        if ($lines === []) {
            $this->settle($po, fn () => 'delivered');

            return null;
        }

        return $this->receive($po, $lines, null, $by);
    }

    /**
     * The rest isn't coming: the PO is delivered with what arrived, and its
     * total becomes what that cost.
     */
    public function close(PurchaseOrder $po, ?string $note): void
    {
        $po->closed_note = $note !== null && trim($note) !== '' ? trim($note) : null;

        $this->settle($po, fn () => 'delivered');
    }

    /**
     * Take back everything that came in, and forget the deliveries: the PO
     * goes back to $status as if nothing had arrived. A PO delivered before
     * deliveries were recorded gives back its full quantities.
     */
    public function undo(PurchaseOrder $po, string $status, ?User $by = null): void
    {
        DB::transaction(function () use ($po, $status, $by) {
            $po->load('items.product', 'items.productVariant', 'items.rawMaterial', 'items.texture', 'deliveries.items');

            $ledger = [
                'user_id' => $by?->id,
                'note' => sprintf('%s is now %s, so what came in on it came off.', $po->po_number, PurchaseOrder::label($status)),
            ];

            foreach ($po->receivedQuantities() as $itemId => $quantity) {
                $item = $po->items->firstWhere('purchase_order_item_id', $itemId);

                if ($item !== null && $quantity > 0) {
                    $this->stockOut($item, $item->countsWhole() ? (int) $quantity : $quantity, $ledger);
                }
            }

            $ids = $po->deliveries->pluck('purchase_order_delivery_id');
            PurchaseOrderDeliveryItem::whereIn('purchase_order_delivery_id', $ids)->delete();
            PurchaseOrderDelivery::whereIn('purchase_order_delivery_id', $ids)->delete();

            $po->closed_note = null;
            $this->settle($po, fn () => $status);
        });
    }

    /**
     * Set the status $decide picks once the deliveries are reloaded, and the
     * total that follows from it (PurchaseOrder::lineValues).
     *
     * @param  callable(PurchaseOrder): string  $decide
     */
    private function settle(PurchaseOrder $po, callable $decide): void
    {
        $po->unsetRelation('deliveries');
        $po->load('items', 'deliveries.items');

        $po->status = $decide($po);
        $po->total_cost = array_sum($po->lineValues());
        $po->save();
    }

    /**
     * @param  array{note: string, user_id: int|null}  $ledger  for a raw material's ledger row
     */
    private function stockIn(PurchaseOrderItem $item, int|float $quantity, array $ledger): void
    {
        if ($item->product) {
            // Into the size-and-colour cell the line names, or the product's
            // first cell when it names none.
            $this->products->give($item->product, $item->productVariant, (int) $quantity);
        } elseif ($item->rawMaterial) {
            // A quantity too small to keep at two decimals comes to 0: no row.
            if ($quantity > 0) {
                $this->materials->receive($item->rawMaterial, (float) $quantity, $ledger);
            }
        } elseif ($item->texture) {
            $item->texture->increment('stock_quantity', $quantity);
        }
    }

    /**
     * @param  array{note: string, user_id: int|null}  $ledger  for a raw material's ledger row
     */
    private function stockOut(PurchaseOrderItem $item, int|float $quantity, array $ledger): void
    {
        if ($item->product) {
            $this->products->take($item->product, $item->productVariant, (int) $quantity);
        } elseif ($item->rawMaterial) {
            $this->materials->takeBack($item->rawMaterial, (float) $quantity, $ledger);
        } elseif ($item->texture) {
            $item->texture->decrement('stock_quantity', $quantity);
        }
    }

    /**
     * The price paid stands for the rest of the order, and is the item's
     * current cost from now on.
     */
    private function keepPrice(PurchaseOrder $po, PurchaseOrderItem $item, float $price): void
    {
        if ((float) $item->cost !== $price) {
            $item->update(['cost' => $price]);
        }

        if ($item->product) {
            // This supplier's cost for it, not the price the shop sells at.
            $item->product->suppliers()->updateExistingPivot($po->supplier_id, ['cost' => $price]);
        } elseif ($item->rawMaterial) {
            $item->rawMaterial->update(['cost_per_unit' => $price]);
        } elseif ($item->texture) {
            $item->texture->update(['cost_per_unit' => $price]);
        }
    }
}
