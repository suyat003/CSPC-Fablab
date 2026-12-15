<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One customer order, with its lines in OrderItem. Table orders.
 *
 * Its status moves in this order, by how it is paid (payment_method):
 *
 *   cash (PAXS):           pending → price_set → approved → paid
 *                          → processing → ready_for_pickup → completed
 *   pr (Purchase Request): pending → price_set → awaiting_pr → approved
 *                          → processing → for_delivery → completed
 *
 * pending waits for an admin to set the final price, price_set for the
 * customer to check out or decline, awaiting_pr for the PR number. An
 * admin records the PAXS receipt (paid) or uploads a PR order's Notice of
 * Award and Purchase Order; staff do the rest. Orders called off on the
 * way end as cancelled. An order with price_first false predates pricing
 * first: it chose how to pay at checkout, and review approved it.
 *
 * Items leave the shelf on submit (Services\ProductStockService); raw
 * materials and textures follow when the price is confirmed
 * (Services\OrderStockService). total_amount is the system's estimate
 * until priceIsConfirmed().
 */
class Order extends Model
{
    protected $primaryKey = 'order_id';

    protected $fillable = [
        'order_number',
        'user_id',
        'status',
        'payment_method',
        'office',
        'total_amount',
        'estimated_total',
        'payment_reference',
        'pr_number',
        'pr_deadline',
        'noa_path',
        'po_path',
        'reason',
        'notify_email',
        'notify_sms',
        'price_first',
        'checkout_deadline',
        'checked_out_at',
        'completed_at',
        'ink_basis',
    ];

    protected $casts = [
        'pr_deadline' => 'datetime',
        'checkout_deadline' => 'datetime',
        'checked_out_at' => 'datetime',
        'completed_at' => 'datetime',
        'notify_email' => 'boolean',
        'notify_sms' => 'boolean',
        'price_first' => 'boolean',
    ];

    /**
     * The columns' own defaults, here too, so an order made in code without
     * them reads the same before and after it is saved.
     */
    protected $attributes = [
        'notify_email' => true,
        'notify_sms' => false,
        'price_first' => false,
    ];

    /**
     * The admin and staff order modals render from the order's JSON, so the
     * labels below travel with it rather than being rebuilt in script.
     */
    protected $appends = ['channel_label', 'ordered_for', 'updates_via'];

    /** Paid at PAXS against the transaction slip. */
    public const METHOD_CASH = 'cash';

    /** Bought through CSPC procurement on a Purchase Request. */
    public const METHOD_PR = 'pr';

    public const METHODS = [self::METHOD_CASH, self::METHOD_PR];

    /**
     * Every status an order can hold. On MySQL the column is an ENUM that says
     * the same thing; on SQLite this list is the only guard, so validation
     * rules should lean on it rather than repeating the strings.
     */
    public const STATUSES = [
        'pending',
        'price_set',
        'awaiting_pr',
        'approved',
        'paid',
        'processing',
        'ready_for_pickup',
        'for_delivery',
        'completed',
        'cancelled',
    ];

    /**
     * The orders directory's categories, as its tabs show them.
     *
     * The panel asked for the directory to be categorised by status into
     * Upcoming, Ongoing, Pickup and For Delivery. Upcoming is everything not
     * yet in production (awaiting review, the customer's checkout, a PR
     * number, or payment); the finished and the cancelled get a tab each, so
     * every order is under one.
     */
    public const GROUPS = [
        'upcoming' => [
            'label' => 'Upcoming',
            'icon' => 'bi-calendar-event',
            'statuses' => ['pending', 'price_set', 'awaiting_pr', 'approved', 'paid'],
            'hint' => 'Not in production yet: awaiting review, checkout, a PR number or payment',
        ],
        'ongoing' => [
            'label' => 'Ongoing',
            'icon' => 'bi-arrow-repeat',
            'statuses' => ['processing'],
            'hint' => 'Being made now',
        ],
        'pickup' => [
            'label' => 'Pickup',
            'icon' => 'bi-bag-check',
            'statuses' => ['ready_for_pickup'],
            'hint' => 'Ready for the customer to collect',
        ],
        'delivery' => [
            'label' => 'For Delivery',
            'icon' => 'bi-truck',
            'statuses' => ['for_delivery'],
            'hint' => 'Going out to the customer',
        ],
        'completed' => [
            'label' => 'Completed',
            'icon' => 'bi-check-circle',
            'statuses' => ['completed'],
            'hint' => 'Handed over',
        ],
        'cancelled' => [
            'label' => 'Cancelled',
            'icon' => 'bi-x-circle',
            'statuses' => ['cancelled'],
            'hint' => 'Rejected, cancelled or closed',
        ],
    ];

    /** The category a status falls under: "upcoming" for a pending order. */
    public static function groupFor(string $status): ?string
    {
        foreach (self::GROUPS as $key => $group) {
            if (in_array($status, $group['statuses'], true)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * How a status reads on screen. Most are a sentence once the underscores
     * go; these two need saying.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'awaiting_pr' => 'Awaiting PR',
            // The price is set and the order waits on the customer to check
            // out, which reads the same from either side of the counter.
            'price_set' => 'Ready for Checkout',
            default => ucwords(str_replace('_', ' ', $status)),
        };
    }

    public function isPurchaseRequest(): bool
    {
        return $this->payment_method === self::METHOD_PR;
    }

    /**
     * The statuses an order holds once the shop has confirmed its price,
     * which it does by approving it (or, for an order submitted for
     * approval, by setting its final price). Until then the total is the
     * system's estimate.
     */
    public const PRICE_CONFIRMED_STATUSES = ['price_set', 'approved', 'paid', 'processing', 'ready_for_pickup', 'for_delivery', 'completed'];

    /**
     * What the system quoted at checkout. An order from before estimates were
     * kept was never re-priced, so its total is its estimate.
     */
    public function estimatedTotal(): float
    {
        return (float) ($this->estimated_total ?? $this->total_amount);
    }

    public function priceIsConfirmed(): bool
    {
        // A priced order waiting on its PR number was priced before checkout.
        return in_array($this->status, self::PRICE_CONFIRMED_STATUSES, true)
            || ($this->price_first && $this->status === 'awaiting_pr');
    }

    // ---------------------------------------- the price first, then checkout

    /**
     * Submitted for approval: FabLab sets the final price first, and the
     * customer checks out after (ICTU suggestions #11). Every order from the
     * cart is, now. An order placed before chose how to pay at checkout,
     * and review approves it as it always did.
     */
    public function isPriceFirst(): bool
    {
        return (bool) $this->price_first;
    }

    /** The final price is set, and the order waits on the customer. */
    public function awaitsCheckout(): bool
    {
        return $this->status === 'price_set';
    }

    /**
     * Whether the customer has chosen how to pay. An order placed before
     * always had; one submitted for approval has once it is checked out.
     */
    public function hasChosenPayment(): bool
    {
        return ! $this->isPriceFirst() || $this->checked_out_at !== null;
    }

    /**
     * Whether this order's raw materials and textures are set aside (or
     * used). An order reserves them when its price is confirmed: at review
     * for an order placed the old way, at pricing for one submitted for
     * approval. So a priced order waiting on its PR number holds them, and
     * an old-style one at the same status does not.
     */
    public function hasMaterialsCommitted(): bool
    {
        return match ($this->status) {
            'pending' => false,
            'awaiting_pr' => $this->isPriceFirst(),
            default => true,
        };
    }

    /**
     * How this order's ink is worked out (ICTU suggestions #5): by size, or
     * measured from the artwork, or none when the review's No ink switch was
     * on and the order drew no ink. The review records the choice; until
     * then it is none, because the switch starts on (the client asked for
     * that), and turning it off goes by size, the FabLab's way. An order
     * reviewed before there was a choice had its ink measured.
     */
    public function inkBasis(): string
    {
        if ($this->ink_basis !== null) {
            return $this->ink_basis;
        }

        return $this->hasMaterialsCommitted()
            ? \App\Services\InkEstimator::MEASURED
            : \App\Services\InkEstimator::NONE;
    }

    /** The checkout window has run out with the price unanswered. */
    public function checkoutWindowHasClosed(): bool
    {
        return $this->awaitsCheckout()
            && $this->checkout_deadline !== null
            && $this->checkout_deadline->isPast();
    }

    /** Whole days left to check out, floored at zero. */
    public function checkoutDaysRemaining(): ?int
    {
        if (! $this->awaitsCheckout() || $this->checkout_deadline === null) {
            return null;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($this->checkout_deadline->copy()->startOfDay(), false));
    }

    /** Whether the shop confirmed a different total from the estimate. */
    public function priceWasAdjusted(): bool
    {
        return abs($this->estimatedTotal() - (float) $this->total_amount) >= 0.005;
    }

    /**
     * How the order is paid for, in the office's own words: over the counter
     * at PAXS, or through CSPC procurement on a Purchase Request.
     */
    public function getChannelLabelAttribute(): string
    {
        if (! $this->hasChosenPayment()) {
            return 'At checkout';
        }

        return $this->isPurchaseRequest() ? 'Procurement' : 'PAXS';
    }

    /**
     * Who the order is for: the office buying it, or the customer themself.
     * Checkout will not take a Purchase Request without an office, so one
     * lacking it predates the question rather than being a personal order.
     * An order not checked out yet hasn't been asked.
     */
    public function getOrderedForAttribute(): string
    {
        if (! $this->hasChosenPayment()) {
            return 'At checkout';
        }

        if (filled($this->office)) {
            return $this->office;
        }

        return $this->isPurchaseRequest() ? 'Office not recorded' : 'Personal';
    }

    /**
     * How the customer asked to hear about this order besides the bell:
     * "Email + SMS", "Email", "SMS", or "In-app only" when they ticked neither.
     */
    public function getUpdatesViaAttribute(): string
    {
        $ways = array_keys(array_filter([
            'Email' => (bool) $this->notify_email,
            'SMS' => (bool) $this->notify_sms,
        ]));

        return $ways === [] ? 'In-app only' : implode(' + ', $ways);
    }

    /**
     * A cashier order counts as paid once an admin has recorded the number
     * on the official receipt. Recording it moves the order from `approved`
     * to `paid`, and the number stays on it from then on — it is what the
     * customer brings to collect the order.
     */
    public function isPaid(): bool
    {
        return ! $this->isPurchaseRequest() && filled($this->payment_reference);
    }

    /**
     * Approved, but the customer has not yet paid at PAXS — or has,
     * and the admin has not recorded the receipt yet. Staff wait on this.
     */
    public function isAwaitingPayment(): bool
    {
        return $this->status === 'approved' && ! $this->isPurchaseRequest();
    }

    /**
     * Whether an admin may record or correct the receipt number: only once
     * the order is approved, and not after it has been handed over or
     * cancelled. PR orders are paid through procurement, never PAXS.
     */
    public function acceptsPayment(): bool
    {
        return ! $this->isPurchaseRequest()
            && in_array($this->status, ['approved', 'paid', 'processing', 'ready_for_pickup', 'for_delivery'], true);
    }

    /**
     * Waiting on the customer to come back with a PR number from procurement.
     */
    public function isAwaitingPr(): bool
    {
        return $this->status === 'awaiting_pr';
    }

    /**
     * The PR window has run out with no number submitted. Only meaningful
     * while the order is still waiting — once it moves on, the deadline is
     * history rather than a verdict.
     */
    public function prWindowHasClosed(): bool
    {
        return $this->isAwaitingPr()
            && $this->pr_deadline !== null
            && $this->pr_deadline->isPast();
    }

    /**
     * Whole days left in the PR window, floored at zero.
     */
    public function prDaysRemaining(): ?int
    {
        if (! $this->isAwaitingPr() || $this->pr_deadline === null) {
            return null;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($this->pr_deadline->copy()->startOfDay(), false));
    }

    /**
     * Build the next order number for a day, e.g. ORDR-20260827-0001.
     *
     * The sequence restarts each day. Suffixes that aren't a plain number are
     * skipped, so the seeded demo orders (ORDR-20260827-PEND and friends) never
     * get read as a counter. Two checkouts racing can land on the same
     * candidate, so callers retry on the order_number unique index.
     *
     * Pass a date to number a backdated order — seeded history, mainly, which
     * must not collide when the seeder is run more than once.
     */
    public static function nextOrderNumber(?\DateTimeInterface $date = null): string
    {
        $prefix = 'ORDR-' . ($date ? \Illuminate\Support\Carbon::instance($date) : now())->format('Ymd') . '-';

        $highest = static::where('order_number', 'like', $prefix . '%')
            ->pluck('order_number')
            ->map(fn ($number) => substr($number, strlen($prefix)))
            ->filter(fn ($suffix) => ctype_digit($suffix))
            ->map(fn ($suffix) => (int) $suffix)
            ->max();

        return $prefix . str_pad((string) (($highest ?? 0) + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the user that owns the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the order items for the order.
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }
}
