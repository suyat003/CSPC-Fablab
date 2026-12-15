<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\CustomerOrderUpdate;
use App\Services\OrderStockService;
use App\Services\PricedOrderService;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * The customer's My Orders: the list, and what they can do to an order.
 *
 * Since ICTU suggestions #11 an order from the cart is submitted for
 * approval. FabLab sets its final price, and then it waits here, Ready for
 * Checkout, for the customer to check out (choose PAXS or a Purchase
 * Request) or decline, within fablab.checkout_days.
 */
class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $orders = Order::where('user_id', Auth::id())
            // The details drawer describes each line: the product, the size
            // and colour cell it took, and the design behind a tailored item.
            ->with(['orderItems.product', 'orderItems.productVariant.color', 'orderItems.customDesign'])
            ->orderBy('created_at', 'desc')
            ->get();

        // The checkout offers these back as the customer types, so someone
        // who orders for the same office every time need not spell it out.
        $pastOffices = Order::where('user_id', Auth::id())
            ->whereNotNull('office')
            ->distinct()
            ->orderBy('office')
            ->pluck('office');

        return view('customer.order.order', compact('orders', 'pastOffices'));
    }

    /**
     * Check out an order whose final price FabLab has set: say how it is
     * paid for, and who it is for.
     *
     * PAXS approves it at once: the transaction slip is ready (and emailed,
     * where the customer asked for email), and they pay at PAXS against it.
     * A Purchase Request parks it as Awaiting PR, with the PR window starting
     * now: the price is final, which is what the PR has to state.
     */
    public function checkout(Request $request, $id)
    {
        $order = Order::where('order_id', $id)
            ->where('user_id', Auth::id())
            ->with('user')
            ->firstOrFail();

        if (! $order->awaitsCheckout()) {
            return back()->with('error', "Order {$order->order_number} isn't waiting for checkout.");
        }

        // Checked here as well as in the nightly sweep: a price that lapsed
        // hours ago shouldn't squeeze through before the sweep runs.
        if ($order->checkoutWindowHasClosed()) {
            return back()->with('error', "The checkout window for order {$order->order_number} closed on {$order->checkout_deadline->format('j M Y')}. Please submit the order again.");
        }

        $request->validate([
            'payment_method' => 'required|in:' . implode(',', Order::METHODS),
            'ordered_for' => 'nullable|in:personal,office',
            'office' => 'nullable|string|max:255',
        ], [
            'payment_method.required' => 'Choose how you are paying: PAXS or a Purchase Request.',
            'office.max' => 'The office name is too long — keep it under 255 characters.',
        ]);

        $method = $request->input('payment_method');
        $isPurchaseRequest = $method === Order::METHOD_PR;

        // A Purchase Request is filed by an office, so one is required there
        // whatever the form said; a PAXS order is personal unless the
        // customer names an office.
        $forOffice = $isPurchaseRequest || $request->input('ordered_for') === 'office';
        $office = $forOffice ? Str::squish((string) $request->input('office')) : '';

        if ($forOffice && $office === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['office' => $isPurchaseRequest
                ? 'A Purchase Request is filed by an office. Enter which office this order is for.'
                : 'Enter which office this order is for.']);
        }

        $order->update([
            'payment_method' => $method,
            'office' => $office !== '' ? $office : null,
            'checked_out_at' => now(),
            'status' => $isPurchaseRequest ? 'awaiting_pr' : 'approved',
            'pr_deadline' => $isPurchaseRequest
                ? now()->addDays((int) config('fablab.pr_deadline_days'))->endOfDay()
                : null,
        ]);

        $total = '₱' . number_format((float) $order->total_amount, 2);

        if ($isPurchaseRequest) {
            Notifier::staffAndAdmins(new CustomerOrderUpdate($order, 'bi-file-earmark-text',
                "checked out at {$total} on a Purchase Request for {$order->office}. It waits for the PR number."));

            return back()->with('success', sprintf(
                'Checked out. File your Purchase Request with %s and enter the PR number on this order by %s.',
                config('fablab.procurement_email'),
                $order->pr_deadline->format('j M Y')
            ));
        }

        // The transaction slip, where the customer asked for email, as
        // approval sent it before prices came first. View Slip has it either way.
        if ($order->notify_email) {
            try {
                \Illuminate\Support\Facades\Mail::to($order->user->email)->send(new \App\Mail\OrderReceipt($order));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Failed to send transaction slip email: ' . $e->getMessage());
            }
        }

        Notifier::staffAndAdmins(new CustomerOrderUpdate($order, 'bi-bag-check',
            "checked out at {$total} and will pay at PAXS."));

        return back()->with('success', "Checked out. Open View Slip and pay {$total} at PAXS against your transaction slip.");
    }

    /**
     * Turn down the final price. The order is cancelled, and everything it
     * held goes back: the items, and the materials set aside for it.
     */
    public function decline($id, PricedOrderService $priced)
    {
        $order = Order::where('order_id', $id)
            ->where('user_id', Auth::id())
            ->with('user')
            ->firstOrFail();

        if (! $priced->release($order, $priced->declinedReason($order))) {
            return back()->with('error', "Order {$order->order_number} isn't waiting for checkout.");
        }

        Notifier::staffAndAdmins(new CustomerOrderUpdate($order, 'bi-x-circle',
            'declined the final price of ₱' . number_format((float) $order->total_amount, 2) . '. The order is cancelled and its stock returned.'));

        return back()->with('success', "Order {$order->order_number} declined. Its items are back in stock, and nothing is charged.");
    }

    /**
     * Record the PR number procurement issued. Holding a number means the
     * request was approved, and that is the only thing FabLab is allowed to
     * take as permission to accept the order.
     *
     * An order priced before checkout has nothing left to review, so the
     * number approves it, and it waits for the Notice of Award. One placed the
     * old way goes to review now.
     */
    public function submitPrNumber(Request $request, $id)
    {
        $request->validate([
            'pr_number' => 'required|string|max:100',
        ]);

        $order = Order::where('order_id', $id)
            ->where('user_id', Auth::id())
            ->with('user')
            ->firstOrFail();

        if (! $order->isAwaitingPr()) {
            return back()->with('error', "Order {$order->order_number} isn't waiting for a PR number.");
        }

        // The window is checked here as well as in the nightly sweep: an order
        // that lapsed hours ago shouldn't squeeze through before the sweep runs.
        if ($order->prWindowHasClosed()) {
            return back()->with('error', "The Purchase Request window for order {$order->order_number} closed on {$order->pr_deadline->format('j M Y')}. Please place the order again.");
        }

        $priced = $order->isPriceFirst();

        $order->update([
            'pr_number' => $request->pr_number,
            'status' => $priced ? 'approved' : 'pending',
        ]);

        if ($priced) {
            Notifier::staffAndAdmins(new CustomerOrderUpdate($order, 'bi-file-earmark-check',
                "entered PR number {$order->pr_number}. Upload the Notice of Award when it comes."));

            return back()->with('success', "PR number recorded. Order {$order->order_number} is approved; FabLab starts on it once the Notice of Award is in.");
        }

        // Now it is reviewable, so this is the point staff and admins hear
        // about it — checkout stayed quiet.
        Notifier::staffAndAdmins(new \App\Notifications\NewOrderPlaced($order));

        return back()->with('success', "PR number recorded. Order {$order->order_number} is now awaiting review.");
    }

    /**
     * Cancel an order before its price is set, or while it waits on its PR
     * number. A priced order waiting on checkout is declined instead. Staff
     * and admins are told, as for a decline.
     */
    public function cancel($id)
    {
        $order = Order::where('order_id', $id)
            ->where('user_id', Auth::id())
            ->with('user')
            ->firstOrFail();

        if (in_array($order->status, ['pending', 'awaiting_pr'], true)) {
            // Read before the status changes: a priced order waiting on its
            // PR number reserved its materials when the price was set.
            $committed = $order->hasMaterialsCommitted();
            $was = $order->status === 'awaiting_pr' ? 'waiting on its PR number' : 'awaiting review';

            $order->status = 'cancelled';
            $order->save();

            // Return Stock, to the same size-and-colour cells it was taken
            // from, and the materials where the order had them set aside.
            $stock = app(OrderStockService::class);
            $stock->returnProducts($order);

            if ($committed) {
                $stock->restore($order);
            }

            // They were told the order came in, so they hear it is off.
            Notifier::staffAndAdmins(new CustomerOrderUpdate($order, 'bi-x-circle',
                "cancelled the order while it was {$was}. Its stock is returned."));

            return redirect()->back()->with('success', 'Order cancelled successfully.');
        }

        return redirect()->back()->with('error', 'Order cannot be cancelled.');
    }

    /**
     * Stream the transaction-slip PDF for an approved order owned by the user.
     */
    public function receipt($id)
    {
        $order = Order::where('order_id', $id)
            ->where('user_id', Auth::id())
            ->with(['orderItems.product', 'user'])
            ->firstOrFail();

        if (!in_array($order->status, \App\Support\TransactionSlip::PRINTABLE_STATUSES)) {
            abort(404);
        }

        $pdf = \App\Support\TransactionSlip::pdf($order);
        return $pdf->stream('Transaction-Slip-' . $order->order_number . '.pdf');
    }
}
