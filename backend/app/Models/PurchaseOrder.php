<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One purchase order to a supplier, for products, raw materials or textures.
 *
 * Table purchase_orders. Its lines are PurchaseOrderItem rows, and what
 * arrived is kept per delivery (PurchaseOrderDelivery). Admins and staff
 * both create one as a draft and work it from the PO page. The status
 * moves in this order (STATUSES):
 *
 *   draft → sent → confirmed → partially_delivered → delivered
 *
 * Deliveries are received while it is sent, confirmed or partially
 * delivered (AWAITING_DELIVERY): it is delivered once every line is in,
 * and partially_delivered until then. Closing a partial one ends it as
 * delivered with what came, and closed_note says why. The PO page offers
 * Cancel (cancelled) while it is draft, sent or confirmed. Still awaiting
 * delivery after expected_delivery_date, it is overdue, and the daily
 * notifications:check-overdue-pos tells staff and admins.
 *
 * A delivery puts stock on the shelf and makes the price paid the item's
 * current cost, all in Services\PurchaseOrderReceiving. total_cost is the
 * sum of lineValues(): what came at the prices paid, plus what is to come.
 */
class PurchaseOrder extends Model
{
    protected $primaryKey = 'purchase_order_id';

    protected $fillable = [
        'po_number',
        'supplier_id',
        'status',
        'expected_delivery_date',
        'overdue_notified_for',
        'total_cost',
        'closed_note',
        'created_by'
    ];

    protected $casts = [
        // The expected delivery date the overdue check last flagged.
        'overdue_notified_for' => 'date',
    ];

    public const STATUSES = ['draft', 'sent', 'confirmed', 'partially_delivered', 'delivered', 'cancelled'];

    public const LABELS = [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'confirmed' => 'Confirmed',
        'partially_delivered' => 'Partially Delivered',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    /** Waiting on the supplier: a delivery can come in, and the PO can go overdue. */
    public const AWAITING_DELIVERY = ['sent', 'confirmed', 'partially_delivered'];

    /** Not finished yet: the admin dashboard's open purchase orders. */
    public const OPEN = ['draft', 'sent', 'confirmed', 'partially_delivered'];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }

    /** Oldest first, the order they came in. */
    public function deliveries()
    {
        return $this->hasMany(PurchaseOrderDelivery::class, 'purchase_order_id')->oldest()->orderBy('purchase_order_delivery_id');
    }

    public function canReceive(): bool
    {
        return in_array($this->status, self::AWAITING_DELIVERY, true);
    }

    /**
     * How much of each line has come in, keyed by purchase_order_item_id.
     *
     * A PO marked delivered before deliveries were recorded has none on file:
     * it came in whole, so every line counts as received in full.
     *
     * @return array<int, float>
     */
    public function receivedQuantities(): array
    {
        $this->loadMissing('items', 'deliveries.items');

        $legacy = $this->status === 'delivered' && $this->deliveries->isEmpty();
        $received = [];

        foreach ($this->items as $item) {
            $received[$item->purchase_order_item_id] = $legacy ? (float) $item->quantity : 0.0;
        }

        foreach ($this->deliveries as $delivery) {
            foreach ($delivery->items as $line) {
                $received[$line->purchase_order_item_id] = ($received[$line->purchase_order_item_id] ?? 0) + $line->quantity;
            }
        }

        return $received;
    }

    /** What is still to come of one line: never below nothing. */
    public function remainingOf(PurchaseOrderItem $item): float
    {
        return max(0.0, round((float) $item->quantity - ($this->receivedQuantities()[$item->purchase_order_item_id] ?? 0), 2));
    }

    /** Every line in? Nothing left to come. */
    public function isFullyReceived(): bool
    {
        $this->loadMissing('items');

        return $this->items->every(fn (PurchaseOrderItem $item) => $this->remainingOf($item) <= 0);
    }

    /**
     * What each line is worth, keyed by purchase_order_item_id: what came in
     * at the prices paid, plus what is still to come at the line's price. A
     * delivered PO expects nothing more, so a line it finished short is worth
     * only what arrived. They add up to total_cost.
     *
     * @return array<int, float>
     */
    public function lineValues(): array
    {
        $this->loadMissing('items', 'deliveries.items');

        $legacy = $this->status === 'delivered' && $this->deliveries->isEmpty();
        $values = [];

        foreach ($this->items as $item) {
            $id = $item->purchase_order_item_id;

            if ($legacy) {
                // Came in whole, at the line's price.
                $values[$id] = (float) $item->quantity * (float) $item->cost;
            } elseif ($this->status === 'delivered') {
                // Nothing more is coming: only the deliveries count (below).
                $values[$id] = 0.0;
            } else {
                // The rest, at the line's price; the deliveries are added below.
                $values[$id] = $this->remainingOf($item) * (float) $item->cost;
            }
        }

        foreach ($this->deliveries as $delivery) {
            foreach ($delivery->items as $line) {
                $values[$line->purchase_order_item_id] = ($values[$line->purchase_order_item_id] ?? 0) + $line->quantity * $line->unit_cost;
            }
        }

        return array_map(fn ($value) => round($value, 2), $values);
    }

    /** Some lines came in short and the rest was given up on. */
    public function wasClosedShort(): bool
    {
        $this->loadMissing('items', 'deliveries.items');

        if ($this->status !== 'delivered' || $this->deliveries->isEmpty()) {
            return false;
        }

        $received = $this->receivedQuantities();

        return $this->items->contains(fn (PurchaseOrderItem $item) => ($received[$item->purchase_order_item_id] ?? 0) < (float) $item->quantity);
    }
}
