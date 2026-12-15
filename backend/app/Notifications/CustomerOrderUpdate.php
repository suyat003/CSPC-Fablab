<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Notifier;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins what a customer did with their order: checked out
 * or declined one FabLab priced (ICTU suggestions #11), entered the PR
 * number on a priced Purchase Request order, or cancelled one still
 * awaiting review or its PR number. Bell only, like NewOrderPlaced.
 *
 * $did finishes the sentence after the customer's name, e.g.
 * "checked out at ₱1,250.00 and will pay at PAXS."
 */
class CustomerOrderUpdate extends Notification
{
    public function __construct(
        public Order $order,
        public string $icon,
        public string $did,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $customer = $this->order->user->fullname ?? 'A customer';

        return [
            'category' => 'order',
            'icon' => $this->icon,
            'title' => "Order {$this->order->order_number}",
            'body' => "{$customer} {$this->did}",
            // The list filtered to this order, rather than the whole list.
            'url' => Notifier::routeFor($notifiable, 'orders.index', ['search' => $this->order->order_number]),
        ];
    }
}
