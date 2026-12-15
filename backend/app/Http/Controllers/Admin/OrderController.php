<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrderList;
use App\Services\OrderStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\Order;

/**
 * The admin's All Orders page: the list, and the steps only an admin takes.
 *
 * - review(): approve or reject an order awaiting review (`pending`).
 *   Approving confirms its prices and reserves its materials
 *   (Services\OrderStockService). An order from the cart then waits as
 *   `price_set` for the customer to check out; an older one is `approved`.
 * - recordPayment(): the PAXS receipt number takes `approved` to `paid`.
 * - uploadDocument(): for a Purchase Request order, the Notice of Award
 *   (to `processing`) and the Purchase Order (to `for_delivery`).
 * - cancel(): an order past review; closePurchaseRequest(): one still
 *   waiting on its PR number. Both put back what the order took.
 *
 * Each step tells the customer (Support\Notifier). The list's filters are
 * Services\OrderList; materials() and export() come from traits shared
 * with Staff\OrderController, which moves orders through production.
 */
class OrderController extends Controller
{
    use \App\Http\Controllers\Concerns\ShowsOrderMaterials;
    use \App\Http\Controllers\Concerns\ExportsOrders;

    public function index(Request $request, OrderList $list)
    {
        $filters = $list->filters($request);
        ['search' => $search, 'status' => $status, 'date' => $date, 'group' => $group] = $filters;
        $perPage = (int) $request->input('per_page', 10);
        // The sizes the page offers. Anything else (a huge or negative number
        // typed into the address bar) falls back to the default.
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $orders = $list->query($filters)
            ->with(['user', 'orderItems'])
            ->paginate($perPage)
            ->withQueryString();

        // The category tabs: Upcoming, Ongoing, Pickup, For Delivery and the
        // rest, each counted under the search and date filters.
        $groupCounts = $list->groupCounts($filters);

        // The Design Inspection popout resolves a recipe's texture out of this.
        $customizerTextures = \App\Models\Texture::customizerPayload();

        return view('admin.order.order', compact('orders', 'search', 'status', 'date', 'group', 'perPage', 'groupCounts', 'customizerTextures'));
    }
    /**
     * Approve or reject an order awaiting review.
     *
     * Only a pending order can be reviewed: re-running this on an approved
     * order would deduct its materials a second time.
     */
    public function review(Request $request, $id, OrderStockService $stock)
    {
        $request->validate([
            'status' => 'required|in:approved,cancelled',
            // The customer reads it on their order, so a rejection always
            // carries one. The modal checks too; this is the backstop.
            'reason' => 'nullable|string|max:1000|required_if:status,cancelled',
            // What the reviewer corrected the ink estimate to, keyed on the
            // material. The service ignores anything the order doesn't already
            // draw, so this only ever narrows or adjusts an existing line.
            'material_quantities' => 'nullable|array',
            'material_quantities.*' => 'nullable|numeric|min:0|max:99999999.9999',
            // The unit price the reviewer confirms each line at, keyed on the
            // order item. What checkout charged is the system's estimate;
            // approving confirms it, and this is where it gets corrected.
            'confirmed_prices' => 'exclude_unless:status,approved|nullable|array',
            'confirmed_prices.*' => 'exclude_unless:status,approved|nullable|numeric|min:0|max:9999999999.99',
            // How the ink is worked out (ICTU #5): none while No ink is on,
            // which is where the review starts; with it off, by size unless
            // the reviewer switched to measured.
            'ink_basis' => ['exclude_unless:status,approved', 'nullable', \Illuminate\Validation\Rule::in(\App\Services\InkEstimator::BASES)],
        ], $this->reasonMessages('rejecting') + [
            'confirmed_prices.*.numeric' => 'A confirmed price must be a number.',
            'confirmed_prices.*.min' => 'A confirmed price cannot be below zero.',
            'confirmed_prices.*.max' => 'A confirmed price is too large.',
        ]);

        $order = Order::with(['user', 'orderItems.product.rawMaterials', 'orderItems.customDesign'])->findOrFail($id);

        if ($order->status !== 'pending') {
            return back()->with('error', "Order {$order->order_number} is already {$this->label($order->status)} and can no longer be reviewed.");
        }

        // Approving commits the shop to producing this, so refuse to do it on
        // materials that aren't there — otherwise stock silently goes negative.
        $overrides = $request->status === 'approved'
            ? array_filter((array) $request->input('material_quantities', []), fn ($value) => $value !== null && $value !== '')
            : [];

        // Nothing sent is the order's own: no ink, as the review starts.
        $inkBasis = $request->status === 'approved'
            ? ($request->input('ink_basis') ?: $order->inkBasis())
            : null;

        if ($request->status === 'approved') {
            $shortages = $stock->shortages($order, $overrides, $inkBasis);

            if ($shortages !== []) {
                return back()->with('error', 'Not enough stock to approve this order: ' . implode('; ', $shortages) . '.');
            }
        }

        // An order submitted for approval (ICTU suggestions #11) has its price
        // set here and waits for the customer to check out; one placed the
        // old way already chose how to pay, so approving it is the last word.
        $setsPrice = $request->status === 'approved' && $order->isPriceFirst();

        DB::transaction(function () use ($order, $request, $stock, $overrides, $setsPrice, $inkBasis) {
            if ($request->status === 'approved') {
                $this->confirmPrices($order, (array) $request->input('confirmed_prices', []));
            }

            $order->update([
                'status' => $setsPrice ? 'price_set' : $request->status,
                'reason' => $request->reason,
                // How long the customer has to check out or decline.
                'checkout_deadline' => $setsPrice
                    ? now()->addDays((int) config('fablab.checkout_days'))->endOfDay()
                    : $order->checkout_deadline,
                'ink_basis' => $inkBasis ?? $order->ink_basis,
            ]);

            if ($request->status === 'approved') {
                // Reserved, not consumed: the shop has committed the material
                // but nobody has made anything yet. Staff starting production
                // turns each reservation into consumption.
                $stock->reserve($order, $overrides, $inkBasis);
            } else {
                // Checkout took the product stock; a rejected order never got
                // as far as consuming materials.
                $stock->returnProducts($order);
            }
        });

        if ($setsPrice) {
            // ICTU suggestions #12: the bell, plus email and SMS as the
            // customer chose when they submitted.
            \App\Support\Notifier::customer($order->user, new \App\Notifications\OrderPriced($order));

            return redirect()->back()->with('success', sprintf(
                'Final price set at ₱%s. %s has until %s to check out or decline.',
                number_format((float) $order->total_amount, 2),
                $order->user->fullname ?? 'The customer',
                $order->checkout_deadline->format('j M Y')
            ));
        }

        // The slip is the approval email, so it goes where the customer asked
        // for email. Without it they open the same PDF with View Slip.
        if ($request->status === 'approved' && $order->notify_email) {
            try {
                \Illuminate\Support\Facades\Mail::to($order->user->email)->send(new \App\Mail\OrderReceipt($order));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Failed to send transaction slip email: ' . $e->getMessage());
            }
        }

        $this->notifyCustomer($order, 'pending', $request->status);

        return redirect()->back()->with('success', 'Order status updated successfully.');
    }

    /**
     * Record the payment for an approved order: the number on the official
     * receipt PAXS issued once the customer paid against their
     * transaction slip.
     *
     * This is the gate to production for a cashier order. Staff cannot start
     * making it until the receipt is on the order, and the customer is told
     * the number because it is what they show to collect the order. The
     * number can be corrected later — a typo should not be permanent — but
     * the customer is only told the first time.
     */
    public function recordPayment(Request $request, $id)
    {
        $order = Order::with('user')->findOrFail($id);

        $request->validate([
            'payment_reference' => [
                'required', 'string', 'max:255',
                // PAXS issues one receipt per payment, so a number
                // already on another order is a typo or a receipt being
                // reused — either way this order must not be marked paid on it.
                function (string $attribute, mixed $value, \Closure $fail) use ($order) {
                    $clash = Order::where('payment_reference', $value)
                        ->where('order_id', '!=', $order->order_id)
                        ->first();

                    if ($clash) {
                        $fail("Receipt number {$value} is already on order {$clash->order_number}. Check the receipt from PAXS.");
                    }
                },
            ],
        ], [
            'payment_reference.required' => 'Enter the number on the receipt PAXS issued.',
        ]);

        if ($order->isPurchaseRequest()) {
            return back()->with('error', "Order {$order->order_number} is a Purchase Request — it is paid through procurement, not PAXS.");
        }

        if (! $order->acceptsPayment()) {
            $message = match ($order->status) {
                'pending' => "Order {$order->order_number} hasn't been approved yet — review it first, then record the payment once the customer has paid.",
                default => "Order {$order->order_number} is {$this->label($order->status)}; its payment can no longer be recorded.",
            };

            return back()->with('error', $message);
        }

        $firstTime = blank($order->payment_reference);
        $order->update([
            'payment_reference' => $request->payment_reference,
            // Recording the receipt is what moves an approved order on. A
            // correction later in the pipeline leaves the status alone.
            'status' => $order->status === 'approved' ? 'paid' : $order->status,
        ]);

        if ($firstTime) {
            \App\Support\Notifier::customer($order->user, new \App\Notifications\PaymentRecorded($order));
        }

        return back()->with('success', $firstTime && $order->status === 'paid'
            ? "Payment recorded — receipt {$order->payment_reference} on order {$order->order_number}. Staff can now start production."
            : "Receipt number on order {$order->order_number} updated to {$order->payment_reference}.");
    }

    /**
     * Cancel an order that is already past review, returning everything it
     * took: finished stock, raw materials and textures.
     */
    public function cancel(Request $request, $id, OrderStockService $stock)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ], $this->reasonMessages('cancelling'));

        $order = Order::with(['user', 'orderItems.product.rawMaterials', 'orderItems.customDesign'])->findOrFail($id);

        // A priced order waiting on checkout can be called off too: it holds
        // its items and the materials reserved when its price was set.
        $cancellable = ['price_set', 'approved', 'paid', 'processing', 'ready_for_pickup', 'for_delivery'];

        if (! in_array($order->status, $cancellable, true)) {
            $message = match ($order->status) {
                'pending' => "Order {$order->order_number} hasn't been reviewed yet — reject it from the review screen instead.",
                'awaiting_pr' => "Order {$order->order_number} is still waiting on its PR number — close it instead, which returns the stock.",
                default => "Order {$order->order_number} is {$this->label($order->status)} and can no longer be cancelled.",
            };

            return back()->with('error', $message);
        }

        $oldStatus = $order->status;

        DB::transaction(function () use ($order, $request, $stock) {
            $order->update([
                'status' => 'cancelled',
                'reason' => $request->reason,
            ]);

            $stock->returnProducts($order);
            $stock->restore($order);
        });

        $this->notifyCustomer($order, $oldStatus, 'cancelled');

        return back()->with('success', "Order {$order->order_number} cancelled and stock returned.");
    }

    /**
     * The two procurement documents a Purchase Request order needs, and what
     * each one releases. Uploading is the act that moves the order, so these
     * stay with the admin alongside review — staff never approve anything.
     */
    private const DOCUMENTS = [
        'noa' => [
            'column' => 'noa_path',
            'label' => 'Notice of Award',
            'from' => 'approved',
            'to' => 'processing',
            'unlocks' => 'production',
        ],
        'po' => [
            'column' => 'po_path',
            'label' => 'Purchase Order',
            'from' => 'processing',
            'to' => 'for_delivery',
            'unlocks' => 'delivery',
        ],
    ];

    /**
     * Attach a Notice of Award or Purchase Order and advance the order.
     */
    public function uploadDocument(Request $request, $id, string $type, OrderStockService $stock)
    {
        abort_unless(isset(self::DOCUMENTS[$type]), 404);

        $spec = self::DOCUMENTS[$type];

        $request->validate([
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $order = Order::with('user')->findOrFail($id);

        if (! $order->isPurchaseRequest()) {
            return back()->with('error', "Order {$order->order_number} was paid at PAXS, so it has no {$spec['label']} step.");
        }

        if ($order->status !== $spec['from']) {
            return back()->with('error', sprintf(
                'The %s can only be uploaded while an order is %s. Order %s is %s.',
                $spec['label'],
                $this->label($spec['from']),
                $order->order_number,
                $this->label($order->status)
            ));
        }

        // Procurement paperwork is not for the whole internet, so it goes to
        // the private disk and is served through an authenticated route —
        // unlike profile photos, which live on the public one.
        $previous = $order->{$spec['column']};
        $path = $request->file('document')->store("orders/{$order->order_id}", 'documents');

        $oldStatus = $order->status;

        $order->update([
            $spec['column'] => $path,
            'status' => $spec['to'],
        ]);

        // A Purchase Request order reaches production through this upload
        // rather than through the staff button, so its reservations have to be
        // converted here too. Without this, PR orders would never consume
        // anything and the materials report would only ever see cash orders.
        if ($spec['to'] === 'processing') {
            $stock->startProduction($order);
        }

        if ($previous) {
            \Illuminate\Support\Facades\Storage::disk('documents')->delete($previous);
        }

        $this->notifyCustomer($order, $oldStatus, $spec['to']);

        return back()->with('success', "{$spec['label']} uploaded — order {$order->order_number} released for {$spec['unlocks']}.");
    }

    /**
     * Stream a stored NOA or PO back. The admin middleware is the gate; the
     * file never sits on a publicly reachable path.
     */
    public function document($id, string $type)
    {
        abort_unless(isset(self::DOCUMENTS[$type]), 404);

        $order = Order::findOrFail($id);
        $path = $order->{self::DOCUMENTS[$type]['column']};

        abort_if(! $path || ! \Illuminate\Support\Facades\Storage::disk('documents')->exists($path), 404);

        return \Illuminate\Support\Facades\Storage::disk('documents')->response($path);
    }

    /**
     * Close an order that is still waiting on its PR number, before the
     * deadline does it automatically.
     */
    public function closePurchaseRequest(Request $request, $id, \App\Services\PurchaseRequestService $purchaseRequests)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ], $this->reasonMessages('closing'));

        $order = Order::with(['user', 'orderItems.product'])->findOrFail($id);

        if (! $purchaseRequests->close($order, $request->reason)) {
            return back()->with('error', "Order {$order->order_number} is {$this->label($order->status)}, not waiting on a PR number.");
        }

        return back()->with('success', "Order {$order->order_number} closed and stock returned.");
    }

    /**
     * Approving an order is the shop confirming its price. A line the
     * reviewer re-priced takes the new unit price and the total follows it;
     * the estimate the customer saw at checkout stays on the order beside it.
     * Prices for lines that aren't on this order are ignored.
     *
     * @param  array<int|string, mixed>  $confirmed  order_item_id => unit price
     */
    private function confirmPrices(Order $order, array $confirmed): void
    {
        $changed = false;

        foreach ($order->orderItems as $item) {
            $value = $confirmed[$item->order_item_id] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $price = round((float) $value, 2);
            if (abs($price - (float) $item->price) < 0.005) {
                continue;
            }

            $item->estimated_price ??= $item->price;
            $item->price = $price;
            $item->save();
            $changed = true;
        }

        if (! $changed) {
            return;
        }

        $order->estimated_total ??= $order->total_amount;
        $order->total_amount = round($order->orderItems->sum(fn ($item) => (float) $item->price * (int) $item->quantity), 2);
        $order->save();
    }

    private function notifyCustomer(Order $order, string $oldStatus, string $newStatus): void
    {
        if ($oldStatus !== $newStatus) {
            \App\Support\Notifier::customer($order->user, new \App\Notifications\OrderStatusChanged($order, $oldStatus, $newStatus));
        }
    }

    private function label(string $status): string
    {
        return str_replace('_', ' ', $status);
    }

    /**
     * Say what is missing in the admin's words, not Laravel's ("The reason
     * field is required when status is cancelled.").
     *
     * @return array<string, string>
     */
    private function reasonMessages(string $doing): array
    {
        $missing = "Give a reason for {$doing} this order. The customer reads it on their order.";

        return [
            'reason.required' => $missing,
            'reason.required_if' => $missing,
            'reason.max' => 'Keep the reason under 1,000 characters.',
        ];
    }
}
