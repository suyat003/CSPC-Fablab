<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The transaction slip email: an "order approved" message
 * (emails/orders/message.blade.php) with the slip attached as a PDF
 * (Support\TransactionSlip).
 *
 * Sent, if the customer ticked email for the order, when an admin approves
 * an order that wasn't priced first (Admin\OrderController::review()), or
 * when the customer checks out a priced order to pay at PAXS
 * (Customer\OrderController::checkout()). `php artisan test:send-receipt`
 * sends one by hand.
 *
 * Not queued: it doesn't implement ShouldQueue, so it goes out during the
 * request, and both callers catch and log a failure.
 */
class OrderReceipt extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The order the slip is for.
     */
    public $order;

    /**
     * Create a new message instance.
     */
    public function __construct($order)
    {
        $this->order = $order;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Transaction Slip - ' . $this->order->order_number,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.message',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $pdf = \App\Support\TransactionSlip::pdf($this->order);

        return [
            \Illuminate\Mail\Mailables\Attachment::fromData(fn() => $pdf->output(), 'Transaction-Slip-' . $this->order->order_number . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
