<?php

namespace App\Notifications;

use App\Models\PurchaseOrder;
use App\Support\Notifier;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Tells staff and admins that a purchase order is overdue.
 *
 * Sent by the daily notifications:check-overdue-pos
 * (Console\Commands\CheckOverduePurchaseOrders, scheduled in
 * bootstrap/app.php) for a PO still waiting on its supplier (sent,
 * confirmed or partially delivered) after its expected delivery date.
 * Each PO is flagged once for each expected date it is given (its
 * overdue_notified_for column). Goes to every active staff member and admin
 * with notifications on (Notifier::staffAndAdmins()). Bell only (the
 * database channel), linking to the PO.
 */
class PurchaseOrderOverdue extends Notification
{
    public function __construct(public PurchaseOrder $purchaseOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $expected = $this->purchaseOrder->expected_delivery_date
            ? Carbon::parse($this->purchaseOrder->expected_delivery_date)->format('M j, Y')
            : 'an earlier date';

        return [
            'category' => 'purchase',
            'icon' => 'bi-clock-history',
            'title' => "PO {$this->purchaseOrder->po_number} overdue",
            'body' => "Expected {$expected} — still " . PurchaseOrder::label($this->purchaseOrder->status) . '.',
            'url' => Notifier::routeFor($notifiable, 'purchase.show', $this->purchaseOrder->purchase_order_id),
            'purchase_order_id' => $this->purchaseOrder->purchase_order_id,
        ];
    }
}
