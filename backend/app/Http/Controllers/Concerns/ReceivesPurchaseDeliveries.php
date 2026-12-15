<?php

namespace App\Http\Controllers\Concerns;

use App\Models\PurchaseOrder;
use App\Notifications\PurchaseOrderStatusChanged;
use App\Services\PurchaseOrderReceiving;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Receive Delivery and Close on a purchase order, for admins and staff alike
 * (ICTU suggestions #6). The work is PurchaseOrderReceiving's; this checks
 * the form and says what happened. It also has the check both controllers'
 * updateStatus() run first (statusChangeRefusal()).
 */
trait ReceivesPurchaseDeliveries
{
    /**
     * What arrived: per line `lines[<item id>][quantity]` and the unit price
     * paid, `lines[<item id>][unit_cost]`, plus a note for the delivery.
     */
    public function receive(Request $request, $id)
    {
        $po = PurchaseOrder::with(['items.product', 'items.rawMaterial', 'items.texture', 'deliveries.items'])->findOrFail($id);

        if (! $po->canReceive()) {
            return back()->with('error', sprintf(
                'A delivery can be received on a sent, confirmed or partially delivered PO. %s is %s.',
                $po->po_number,
                PurchaseOrder::label($po->status),
            ));
        }

        $validated = $request->validate([
            'lines' => 'required|array',
            'lines.*.quantity' => 'nullable|numeric|min:0',
            'lines.*.unit_cost' => 'nullable|numeric|min:0|max:9999999999',
            'note' => 'nullable|string|max:1000',
        ]);

        $lines = [];
        $errors = [];

        foreach ($po->items as $item) {
            $key = $item->purchase_order_item_id;
            $input = $validated['lines'][$key] ?? [];
            $quantity = (float) ($input['quantity'] ?? 0);

            if ($quantity <= 0) {
                continue;
            }

            $remaining = $po->remainingOf($item);

            if ($item->countsWhole() && floor($quantity) != $quantity) {
                $errors["lines.{$key}.quantity"] = "{$item->itemName()} is counted in whole units.";
            } elseif ($quantity > $remaining) {
                $errors["lines.{$key}.quantity"] = sprintf(
                    'Only %s %s of %s is still to come.',
                    rtrim(rtrim(number_format($remaining, 2, '.', ''), '0'), '.'),
                    $item->unit() ?? '',
                    $item->itemName(),
                );
            }

            $lines[$key] = [
                'quantity' => $quantity,
                // Left blank, the price is the line's as ordered.
                'unit_cost' => ($input['unit_cost'] ?? null) !== null ? (float) $input['unit_cost'] : (float) $item->cost,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'Enter how much arrived of at least one item.']);
        }

        $oldStatus = $po->status;
        app(PurchaseOrderReceiving::class)->receive($po, $lines, $validated['note'] ?? null, Auth::user());
        $po->refresh();

        if ($oldStatus !== $po->status) {
            Notifier::staffAndAdmins(new PurchaseOrderStatusChanged($po, $oldStatus, $po->status));
        }

        if ($po->status === 'delivered') {
            return back()->with('success', "Delivery received. Everything on {$po->po_number} is in.");
        }

        $complete = $po->items->filter(fn ($item) => $po->remainingOf($item) <= 0)->count();

        return back()->with('success', sprintf(
            'Delivery received. %d of %d %s complete; the rest is still to come.',
            $complete,
            $po->items->count(),
            $po->items->count() === 1 ? 'line is' : 'lines are',
        ));
    }

    /**
     * The rest of a partially delivered PO isn't coming: finish it with what
     * arrived, and say why.
     */
    public function close(Request $request, $id)
    {
        $po = PurchaseOrder::with(['items', 'deliveries.items', 'supplier'])->findOrFail($id);

        if ($po->status !== 'partially_delivered') {
            return back()->with('error', "Only a partially delivered PO can be closed short. {$po->po_number} is " . PurchaseOrder::label($po->status) . '.');
        }

        $validated = $request->validate(['note' => 'nullable|string|max:1000']);

        app(PurchaseOrderReceiving::class)->close($po, $validated['note'] ?? null);
        $po->refresh();

        Notifier::staffAndAdmins(new PurchaseOrderStatusChanged($po, 'partially_delivered', $po->status));

        return back()->with('success', sprintf(
            '%s closed with what arrived. Its total is now ₱%s.',
            $po->po_number,
            number_format((float) $po->total_cost, 2),
        ));
    }

    /**
     * Why updateStatus() must not move this PO to $status, or null when it
     * may. The PO page offers only the sensible moves; this stops a page
     * left open from before a change, or a request made by hand, from the
     * rest. A cancelled PO stays cancelled. "Delivered" puts the rest of the
     * order on the shelf, so only a PO that is waiting for a delivery (the
     * same ones Receive Delivery takes) can be marked delivered.
     */
    protected function statusChangeRefusal(PurchaseOrder $po, string $status): ?string
    {
        if ($po->status === $status) {
            return null;
        }

        if ($po->status === 'cancelled') {
            return "{$po->po_number} is cancelled, so its status can't change.";
        }

        if ($status === 'delivered' && ! $po->canReceive()) {
            return "{$po->po_number} is " . PurchaseOrder::label($po->status) . '. Only an order waiting for a delivery can be marked delivered.';
        }

        return null;
    }
}
