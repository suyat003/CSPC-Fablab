<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * FabLab has set the final price of an order the customer submitted for
 * approval, and it waits for them to check out or decline (ICTU suggestions
 * #11 and #12). Always the bell; email and SMS as they chose when they
 * submitted it.
 */
class OrderPriced extends Notification
{
    use Concerns\FollowsUpdateChoice;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    /** One SMS: 160 plain characters and no link (see FollowsUpdateChoice). */
    public function toSms(object $notifiable): string
    {
        return sprintf(
            'FABLAB: Order %s is priced at %s. Check out in My Orders by %s, or decline it.',
            $this->order->order_number,
            $this->smsAmount($this->order->total_amount),
            $this->order->checkout_deadline?->format('j M') ?? 'the deadline'
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->order->order_number} - Final price set")
            ->view('emails.orders.priced', ['order' => $this->order]);
    }

    public function toArray(object $notifiable): array
    {
        $order = $this->order;

        $body = 'FabLab set the final price at ₱' . number_format((float) $order->total_amount, 2);

        if ($order->priceWasAdjusted()) {
            $body .= ' (your estimate was ₱' . number_format($order->estimatedTotal(), 2) . ')';
        }

        $body .= '. Check out by ' . ($order->checkout_deadline?->format('j M Y') ?? 'the deadline') . ', or decline it.';

        return [
            'category' => 'order',
            'icon' => 'bi-tag',
            'title' => "Order {$order->order_number} is ready for checkout",
            'body' => $body,
            // Fragment opens this order's details drawer on arrival.
            'url' => route('customer.orders.index', [], false) . '#order-' . $order->order_id,
            'order_id' => $order->order_id,
        ];
    }
}
