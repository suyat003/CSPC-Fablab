<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Releasing an order whose final price was set but never checked out
 * (ICTU suggestions #11).
 *
 * Both ways it happens land here, so the stock arithmetic can't drift apart
 * between them: the customer declining the price (Customer\OrderController::
 * decline), and the nightly sweep closing one whose checkout window ran out
 * (orders:close-unclaimed-prices). Like PurchaseRequestService, which does
 * the same for an order waiting on its PR number.
 */
class PricedOrderService
{
    public function __construct(private OrderStockService $stock)
    {
    }

    /**
     * Cancel an order waiting on checkout, giving back what it holds: the
     * finished goods it took when it was submitted, and the materials and
     * textures reserved when its price was set.
     */
    public function release(Order $order, string $reason): bool
    {
        if (! $order->awaitsCheckout()) {
            return false;
        }

        DB::transaction(function () use ($order, $reason) {
            $order->update([
                'status' => 'cancelled',
                'reason' => $reason,
            ]);

            $this->stock->returnProducts($order);
            $this->stock->restore($order);
        });

        return true;
    }

    /** Why an order the customer turned down was cancelled; both sides read it. */
    public function declinedReason(Order $order): string
    {
        return sprintf('Declined by the customer at the final price of ₱%s.', number_format((float) $order->total_amount, 2));
    }

    /** Why the sweep cancelled one: the window ran out rather than anyone deciding. */
    public function lapsedReason(Order $order): string
    {
        return sprintf(
            'Not checked out before the checkout window closed on %s.',
            $order->checkout_deadline?->format('j M Y') ?? 'the deadline'
        );
    }

    /** Every priced order whose checkout window has run out. */
    public function lapsed()
    {
        return Order::with('user', 'orderItems.product')
            ->where('status', 'price_set')
            ->whereNotNull('checkout_deadline')
            ->where('checkout_deadline', '<', now())
            ->get();
    }
}
