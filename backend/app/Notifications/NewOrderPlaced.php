<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Notifier;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins that an order is waiting for them to review.
 *
 * Sent when a customer submits their cart for approval
 * (Customer\CartController::submit()), and when an order placed before
 * prices came first gets its PR number and goes to review
 * (Customer\OrderController::submitPrNumber()). Goes to every active staff
 * member and admin with notifications on (Notifier::staffAndAdmins()).
 * Bell only (the database channel), linking to the order list searched to
 * this order. OrderPlaced is the customer's own confirmation.
 */
class NewOrderPlaced extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $customer = $this->order->user->fullname ?? 'A customer';

        return [
            'category' => 'order',
            'icon' => 'bi-cart-plus',
            'title' => "New order {$this->order->order_number}",
            'body' => "{$customer} placed an order worth ₱" . number_format((float) $this->order->total_amount, 2) . '.',
            // The list filtered to this order, rather than the whole list.
            'url' => Notifier::routeFor($notifiable, 'orders.index', ['search' => $this->order->order_number]),
        ];
    }
}
