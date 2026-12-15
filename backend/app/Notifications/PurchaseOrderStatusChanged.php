<?php

namespace App\Notifications;

use App\Models\PurchaseOrder;
use App\Support\Notifier;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins that a purchase order's status has changed.
 *
 * Sent whenever a PO's status really changes: by updateStatus() on the
 * admin and staff PurchaseOrderController, and by Receive Delivery and
 * Close (Http\Controllers\Concerns\ReceivesPurchaseDeliveries). Goes to
 * every active staff member and admin with notifications on
 * (Notifier::staffAndAdmins()). Bell only (the database channel), linking
 * to the PO.
 */
class PurchaseOrderStatusChanged extends Notification
{
    public function __construct(
        public PurchaseOrder $purchaseOrder,
        public string $oldStatus,
        public string $newStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $supplier = $this->purchaseOrder->supplier->name ?? 'supplier';

        return [
            'category' => 'purchase',
            'icon' => 'bi-truck',
            'title' => "PO {$this->purchaseOrder->po_number}",
            'body' => ucfirst($supplier) . " — status changed to " . PurchaseOrder::label($this->newStatus) . '.',
            'url' => Notifier::routeFor($notifiable, 'purchase.show', $this->purchaseOrder->purchase_order_id),
            'purchase_order_id' => $this->purchaseOrder->purchase_order_id,
        ];
    }
}
