{{-- How an order is paid — at PAXS, or through CSPC procurement — and who it
     is for: an office, or the customer themself. The customer's order list
     gives it a column of its own; the admin and staff lists already fill a
     laptop screen, so there it rides under the customer's email. It wraps
     rather than truncating, so it never makes a column wider than its
     neighbours already need. --}}
@php
    $isOfficeOrder = filled($order->office) || $order->isPurchaseRequest();
@endphp
<div class="d-flex flex-wrap align-items-center column-gap-2 row-gap-1 lh-sm">
    {{-- Submitted for approval and not checked out yet: neither is chosen
         (ICTU suggestions #11), so say that once rather than twice. --}}
    @if (! $order->hasChosenPayment())
        <span class="text-muted small"><i class="bi bi-hourglass-split me-1"></i>Chosen at checkout</span>
    @else
        <span class="order-channel-pill {{ $order->isPurchaseRequest() ? 'is-procurement' : 'is-paxs' }} d-inline-flex align-items-center rounded-pill fw-semibold flex-shrink-0">
            {{ $order->channel_label }}
        </span>
        <span class="fw-semibold text-dark small">
            <i class="bi {{ $isOfficeOrder ? 'bi-building' : 'bi-person' }} me-1 text-muted"></i>{{ $order->ordered_for }}
        </span>
    @endif
</div>

@once
    <style>
        .order-channel-pill {
            font-size: 0.65rem;
            padding: 1px 8px;
        }
        .order-channel-pill.is-procurement { background-color: rgba(111, 66, 193, 0.12); color: #6f42c1; }
        .order-channel-pill.is-paxs { background-color: rgba(32, 201, 151, 0.15); color: #0f8a6a; }

        /* Dark mode (partials/dark-theme): the same hues, lifted to read on dark. */
        [data-bs-theme="dark"] .order-channel-pill.is-procurement { background-color: rgba(163, 124, 240, 0.18); color: #c4a8ff; }
        [data-bs-theme="dark"] .order-channel-pill.is-paxs { background-color: rgba(32, 201, 151, 0.18); color: #5fe0b8; }
    </style>
@endonce
