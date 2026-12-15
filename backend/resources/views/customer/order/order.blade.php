@extends('layout.app')

@section('content')
    <style>
        /* ============================================
           Order History — Grid / Table View Toggle
           ============================================ */
        .order-view-toggle {
            background-color: #fff;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 4px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        .order-view-btn {
            border: 0;
            background: transparent;
            color: #6c757d;
            padding: 6px 12px;
            border-radius: 8px;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        .order-view-btn:hover {
            background-color: #f1f4f8;
            color: #0e2e45;
        }
        .order-view-btn.active {
            background-color: #0e2e45;
            color: #ffc508;
        }
        .order-view-btn.active:hover {
            background-color: #0e2e45;
            color: #ffc508;
        }


        /* ============================================
           Order Details Drawer (admin theme)
           ============================================ */
        .customer-order-details-drawer { background-color: #fff; }

        .customer-order-details-header {
            background: linear-gradient(135deg, #05111a 0%, #0e2e45 100%);
            padding: 22px 22px 18px;
            position: relative;
        }
        .customer-order-details-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 197, 8, 0.3), transparent);
        }

        .customer-order-details-eyebrow {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255, 197, 8, 0.85);
        }

        .customer-order-details-close {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.85);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }
        .customer-order-details-close:hover {
            background: rgba(255, 197, 8, 0.12);
            color: #ffc508;
            border-color: rgba(255, 197, 8, 0.3);
        }

        .customer-order-details-body { background-color: #fff; }

        .customer-order-details-summary {
            background-color: #f8f9fa;
            border: 1px solid rgba(0, 0, 0, 0.04);
            border-radius: 12px;
            padding: 14px 16px;
        }

        .customer-order-details-receipt {
            background-color: rgba(255, 197, 8, 0.1);
            border: 1px dashed rgba(153, 116, 4, 0.45);
            border-radius: 12px;
            padding: 12px 16px;
        }
        .customer-order-details-receipt-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #997404;
        }
        .customer-order-details-receipt-number {
            font-family: var(--bs-font-monospace);
            font-size: 1.15rem;
            font-weight: 700;
            color: #0e2e45;
            word-break: break-all;
        }

        .customer-order-details-section-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6c757d;
            padding-bottom: 10px;
            margin-bottom: 12px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .customer-order-details-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 10px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 12px;
            background-color: #fff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .customer-order-details-item:hover {
            border-color: rgba(14, 46, 69, 0.18);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        /* A tailored item unfolds beneath its row: the design as saved, what
           went on it, and how the price was built up. */
        .customer-order-details-design {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 0.8rem;
        }
        .customer-order-details-design-preview {
            background-color: #fff;
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 8px;
            padding: 6px;
            text-align: center;
        }
        .customer-order-details-design-preview img {
            max-width: 100%;
            max-height: 170px;
            object-fit: contain;
        }
        .customer-order-details-design-grid {
            display: grid;
            grid-template-columns: 4.5rem minmax(0, 1fr);
            row-gap: 4px;
            column-gap: 8px;
            align-items: start;
        }
        .customer-order-details-design-price {
            border-top: 1px dashed rgba(0, 0, 0, 0.1);
            padding-top: 8px;
        }
        .customer-order-details-design-price > div + div { margin-top: 2px; }

        /* ============================================
           Mobile responsiveness ( < lg / 992px )
           See ResponsiveMobileNote.md (§4 toolbar, §5 table)
           ============================================ */

        /* Desktop: render the search/filter dropdowns inline & static
           so they behave like plain inputs (no popup, single field). */
        @media (min-width: 992px) {
            .search-dd .dropdown-menu.search-menu,
            .filter-dd .dropdown-menu.filter-menu {
                position: static !important;
                display: block !important;
                float: none;
                width: 100%;
                margin: 0;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
                background: transparent;
            }
            .filter-dd .filter-menu .form-select {
                width: auto !important;
            }
        }

        @media (max-width: 991.98px) {
            .search-dd .dropdown-menu.search-menu {
                width: min(82vw, 360px);
            }
            .filter-dd .dropdown-menu.filter-menu {
                width: min(82vw, 320px);
            }

            /* Maximize the horizontally-scrolling table: pull the card
               to the page gutter, force single-line cells. */
            .data-table-card {
                margin-left: -0.75rem;
                margin-right: -0.75rem;
                border-radius: 0 !important;
            }
            .data-table-card .table {
                min-width: 880px;
            }
            .data-table-card .table th,
            .data-table-card .table td {
                white-space: nowrap;
            }

            /* Compact the page header + stat strip. */
            .order-history-title {
                font-size: 1.25rem;
            }
        }

        /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
        [data-bs-theme="dark"] .order-view-toggle { background-color: var(--fl-surface); border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .order-view-btn { color: var(--fl-text-muted); }
        [data-bs-theme="dark"] .order-view-btn:hover { background-color: var(--fl-surface-2); color: #95c6e9; }
        [data-bs-theme="dark"] .customer-order-details-drawer { background-color: var(--fl-surface); }
        [data-bs-theme="dark"] .customer-order-details-body { background-color: var(--fl-surface); }
        [data-bs-theme="dark"] .customer-order-details-summary { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .customer-order-details-receipt { border: 1px dashed rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .customer-order-details-receipt-label { color: #f9dc86; }
        [data-bs-theme="dark"] .customer-order-details-receipt-number { color: #95c6e9; }
        [data-bs-theme="dark"] .customer-order-details-section-title { color: var(--fl-text-muted); border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .customer-order-details-item { background-color: var(--fl-surface); border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .customer-order-details-item:hover { border-color: rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .customer-order-details-design { background-color: var(--fl-surface-2); }
        [data-bs-theme="dark"] .customer-order-details-design-preview { background-color: var(--fl-surface); border: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .customer-order-details-design-price { border-top: 1px dashed rgba(255, 255, 255, 0.1); }
    </style>

    <div class="d-flex vh-100" style="background-color: #f8f9fa; overflow: hidden;">
        <!-- Desktop Sidebar -->
        <aside class="d-none d-md-block border-end border-white border-opacity-10 shadow-sm position-fixed top-0 start-0 h-100" style="width: 280px; z-index: 1040; background-color: #05111a;">
            @include('customer.partials.sidebar')
        </aside>

        <!-- Spacer for fixed sidebar -->
        <div class='d-none d-md-block sidebar-spacer flex-shrink-0' style='width: 280px;'></div>

        <!-- Spacer for fixed sidebar -->

        <!-- Mobile Sidebar (Offcanvas) -->
        <div class="offcanvas offcanvas-start border-0" tabindex="-1" id="customerSidebarOffcanvas"
            aria-labelledby="customerSidebarOffcanvasLabel" style="width: 280px; background-color: #0e2e45;">
            <div class="offcanvas-body p-0 overflow-hidden">
                @include('customer.partials.sidebar')
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-grow-1 d-flex flex-column" style="background-color: #f1f4f8; overflow: hidden;">
            <!-- Top Navbar -->
            <header class="flex-shrink-0 bg-white shadow-sm" style="z-index: 1042;">
                @include('customer.partials.navbar')
            </header>

            <!-- Page Content -->
            <main class="flex-grow-1 p-3 p-md-4" style="overflow-y: auto;">
                <div class="container-fluid">
                    @php
                        // The panel's categories for the directory, counted over this
                        // customer's orders. The page filters them in the browser.
                        $groupCounts = ['all' => $orders->count()] + collect(\App\Models\Order::GROUPS)
                            ->map(fn ($group) => $orders->whereIn('status', $group['statuses'])->count())
                            ->all();
                    @endphp
                    <div class="mb-3">
                        <h3 class="fw-bold text-dark mb-1 order-history-title">Order History</h3>
                        <p class="text-muted small mb-0">Review your past orders and their statuses.</p>
                    </div>

                    @if($orders->count() > 0)
                        @include('partials.order-group-tabs', ['clientSide' => true, 'group' => ''])
                    @endif

                    @if($orders->count() > 0)
                        <!-- Filters & Search -->
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-3">
                                <div class="row g-2 align-items-center">
                                    <div class="col-auto">
                                        <div class="btn-group order-view-toggle" role="group"
                                            aria-label="View mode">
                                            <button type="button" class="btn order-view-btn" data-view="grid"
                                                data-bs-toggle="tooltip" title="Grid view">
                                                <i class="bi bi-grid-3x3-gap-fill"></i>
                                            </button>
                                            <button type="button" class="btn order-view-btn active" data-view="table"
                                                data-bs-toggle="tooltip" title="Table view">
                                                <i class="bi bi-list-ul"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Search: inline input on desktop; collapses behind
                                         the search icon as a dropdown on mobile. -->
                                    <div class="col-auto col-lg dropdown search-dd">
                                        <button type="button"
                                            class="btn btn-light rounded-2 d-lg-none search-toggle"
                                            data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                            aria-expanded="false" title="Search">
                                            <i class="bi bi-search text-primary"></i>
                                        </button>
                                        <div class="dropdown-menu search-menu border-0 shadow p-2 p-lg-0">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0 rounded-start-2 ps-3">
                                                    <i class="bi bi-search text-muted"></i>
                                                </span>
                                                <input type="text" id="orderSearchInput"
                                                    class="form-control border-start-0 rounded-end-2 ps-0"
                                                    placeholder="Search by Order ID...">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Status + date filters collapse behind one icon on mobile. -->
                                    <div class="col-auto dropdown filter-dd">
                                        <button type="button"
                                            class="btn btn-light rounded-2 d-lg-none filter-toggle"
                                            data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                            aria-expanded="false" title="Filters">
                                            <i class="bi bi-funnel text-primary"></i>
                                        </button>
                                        <div class="dropdown-menu filter-menu border-0 shadow p-2 p-lg-0">
                                            <div class="d-flex flex-column flex-lg-row gap-2">
                                                <select id="orderStatusFilter"
                                                    class="form-select rounded-2 w-100">
                                                    <option value="">All Statuses</option>
                                                    @foreach(\App\Models\Order::STATUSES as $s)
                                                        <option value="{{ $s }}">
                                                            {{ \App\Models\Order::statusLabel($s) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <select id="orderDateFilter"
                                                    class="form-select rounded-2 w-100">
                                                    <option value="">All Time</option>
                                                    <option value="today">Today</option>
                                                    <option value="week">This Week</option>
                                                    <option value="month">This Month</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-auto">
                                        <button type="button" id="orderFilterReset"
                                            class="btn btn-light rounded-2 flex-shrink-0" data-bs-toggle="tooltip"
                                            title="Reset filters">
                                            <i class="bi bi-arrow-clockwise text-primary"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="orderNoResults" class="text-center py-5 d-none">
                            <div class="mb-3">
                                <i class="bi bi-search text-muted display-4 opacity-25"></i>
                            </div>
                            <h5 class="fw-bold text-dark">No matching orders</h5>
                            <p class="text-muted small mb-0">Try a different search term or status.</p>
                        </div>

                        <div class="row g-3 g-md-4 d-none" id="orderGrid">
                            @foreach($orders as $order)
                                <div class="col-12 col-md-6 col-lg-4 order-card-wrapper"
                                    data-order-number="{{ strtolower($order->order_number) }}"
                                    data-status="{{ $order->status }}"
                                    data-group="{{ \App\Models\Order::groupFor($order->status) }}"
                                    data-created-at="{{ $order->created_at->toDateString() }}">
                                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                                        <div class="card-header bg-white border-bottom p-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted small text-uppercase fw-bold">Order
                                                    #{{ $order->order_number }}</span>
                                                @php
                                                    $statusColors = [
                                                        'pending' => 'bg-warning text-dark',
                                                        'price_set' => 'bg-accent text-primary',
                                                        'processing' => 'bg-info text-white',
                                                        'awaiting_pr' => 'bg-secondary text-white',
                                                        'ready_for_pickup' => 'bg-primary text-white',
                                                        'for_delivery' => 'bg-primary text-white',
                                                        'completed' => 'bg-success text-white',
                                                        'cancelled' => 'bg-danger text-white',
                                                    ];
                                                    $statusLabel = \App\Models\Order::statusLabel($order->status);
                                                    $badgeClass = $statusColors[$order->status] ?? 'bg-secondary text-white';
                                                @endphp
                                                <span
                                                    class="badge {{ $badgeClass }} rounded-pill px-2 py-1">{{ $statusLabel }}</span>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-calendar3 me-1"></i> {{ $order->created_at->format('M d, Y') }}
                                            </div>
                                        </div>

                                        <div class="card-body p-3 d-flex flex-column">
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between align-items-center gap-3 mb-1">
                                                    <span class="text-muted small text-nowrap">Ordered for</span>
                                                    <span class="fw-medium text-end text-truncate" title="{{ $order->ordered_for }}">{{ $order->ordered_for }}</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="text-muted small">Paid through</span>
                                                    <span class="fw-medium">{{ $order->channel_label }}</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="text-muted small">Total Amount</span>
                                                    <span class="text-end">
                                                        @include('partials.order-price-note')
                                                        <span class="fw-bold text-primary fs-5 ms-1">₱{{ number_format($order->total_amount, 2) }}</span>
                                                    </span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-muted small">Items</span>
                                                    <span class="fw-medium">{{ $order->orderItems->sum('quantity') }} items</span>
                                                </div>
                                            </div>

                                            @if($order->status == 'pending')
                                                <div class="alert alert-warning d-flex align-items-start mb-3 p-2 small border-0 bg-warning bg-opacity-10 text-dark rounded-3"
                                                    role="alert">
                                                    <i class="bi bi-hourglass-split me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Waiting for Approval</span><br>
                                                        @if($order->isPriceFirst())
                                                            FabLab is reviewing your order and will set the final price. You check out after that.
                                                        @else
                                                            Please wait for admin approval before paying.
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            {{-- ICTU suggestions #11: the price is set, and the order waits on the customer. --}}
                                            @if($order->awaitsCheckout())
                                                <div class="alert d-flex align-items-start mb-3 p-2 small border-0 rounded-3 text-dark"
                                                    style="background-color: rgba(255, 197, 8, 0.15);" role="alert">
                                                    <i class="bi bi-tag-fill me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Final Price Set - Action Required</span><br>
                                                        Check out by {{ $order->checkout_deadline?->format('j M Y') ?? 'the deadline' }}
                                                        @if(! is_null($order->checkoutDaysRemaining()))
                                                            ({{ $order->checkoutDaysRemaining() === 0 ? 'today' : $order->checkoutDaysRemaining() . ' ' . \Illuminate\Support\Str::plural('day', $order->checkoutDaysRemaining()) . ' left' }}),
                                                        @endif
                                                        or decline it. Your items are held until then.
                                                    </div>
                                                </div>
                                            @endif

                                            @if($order->status == 'approved')
                                                <div class="alert alert-info d-flex align-items-start mb-3 p-2 small border-0 bg-info bg-opacity-10 text-primary rounded-3"
                                                    role="alert">
                                                    <i class="bi bi-envelope-check-fill me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Order Approved - Action Required</span><br>
                                                        @if($order->notify_email)
                                                            A transaction slip has been sent to your email. Please present it to PAXS
                                                            to process your payment.
                                                        @else
                                                            Open your transaction slip with <strong>View Slip</strong> below and present it
                                                            to PAXS to process your payment.
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            @if($order->status == 'processing')
                                                <div class="alert alert-info d-flex align-items-start mb-3 p-2 small border-0 bg-info bg-opacity-10 text-info rounded-3"
                                                    role="alert">
                                                    <i class="bi bi-gear-wide-connected me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Processing Order</span><br>
                                                        Your order is being processed by our staff. Please wait for updates.
                                                    </div>
                                                </div>
                                            @endif

                                            @if($order->status == 'ready_for_pickup')
                                                <div class="alert alert-success d-flex align-items-start mb-3 p-2 small border-0 bg-success bg-opacity-10 text-success rounded-3"
                                                    role="alert">
                                                    <i class="bi bi-geo-alt-fill me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Ready for Pickup!</span><br>
                                                        Please proceed to Fablab office to get your product.<br>
                                                        And bring the payment receipt for checking.
                                                    </div>
                                                </div>
                                            @endif

                                            @if($order->status == 'completed')
                                                <div class="alert alert-success d-flex align-items-start mb-3 p-2 small border-0 bg-success bg-opacity-10 text-success rounded-3"
                                                    role="alert">
                                                    <i class="bi bi-patch-check-fill me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Order Completed</span><br>
                                                        Thank you for choosing Fablab! We hope to serve you again soon.
                                                    </div>
                                                </div>
                                            @endif

                                            @if($order->status == 'cancelled' && $order->reason)
                                                <div class="alert alert-danger d-flex align-items-start mb-3 p-2 small border-0 bg-danger bg-opacity-10 text-danger rounded-3"
                                                    role="alert">
                                                    <i class="bi bi-x-circle-fill me-2 mt-1"></i>
                                                    <div class="lh-sm">
                                                        <span class="fw-bold">Order Cancelled</span><br>
                                                        Reason: {{ $order->reason }}
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="mt-auto">
                                                <div class="d-flex gap-2">
                                                    <button
                                                        class="btn btn-light text-primary fw-bold btn-sm table-action-btn border shadow-sm flex-grow-1"
                                                        type="button" data-bs-toggle="offcanvas"
                                                        data-bs-target="#orderDetails-{{ $order->order_id }}"
                                                        aria-controls="orderDetails-{{ $order->order_id }}">
                                                        Details <i class="bi bi-arrow-right-short ms-1"></i>
                                                    </button>

                                                    @if($order->status == 'awaiting_pr')
                                                        {{-- The number from procurement is what releases this. --}}
                                                        <button type="button"
                                                            class="btn btn-warning btn-sm table-action-btn shadow-sm flex-grow-1 fw-bold"
                                                            data-bs-toggle="modal" data-bs-target="#prNumberModal"
                                                            data-order-number="{{ $order->order_number }}"
                                                            data-deadline="{{ $order->pr_deadline?->format('j M Y') }}"
                                                            data-url="{{ route('customer.orders.prNumber', $order->order_id) }}">
                                                            <i class="bi bi-file-earmark-text me-1"></i>Enter PR Number
                                                        </button>
                                                    @elseif($order->awaitsCheckout())
                                                        <button type="button"
                                                            class="btn btn-accent btn-sm table-action-btn shadow-sm flex-grow-1 fw-bold"
                                                            data-bs-toggle="modal" data-bs-target="#checkoutOrderModal"
                                                            data-order-number="{{ $order->order_number }}"
                                                            data-total="₱{{ number_format($order->total_amount, 2) }}"
                                                            data-deadline="{{ $order->checkout_deadline?->format('j M Y') }}"
                                                            data-url="{{ route('customer.orders.checkout', $order->order_id) }}">
                                                            <i class="bi bi-bag-check me-1"></i>Check Out
                                                        </button>
                                                        <button type="button"
                                                            class="btn btn-outline-danger btn-sm table-action-btn shadow-sm fw-bold"
                                                            data-bs-toggle="modal" data-bs-target="#declineOrderModal"
                                                            data-order-number="{{ $order->order_number }}"
                                                            data-total="₱{{ number_format($order->total_amount, 2) }}"
                                                            data-url="{{ route('customer.orders.decline', $order->order_id) }}">
                                                            Decline
                                                        </button>
                                                    @elseif($order->status == 'pending')
                                                        <button type="button"
                                                            class="btn btn-outline-danger btn-sm table-action-btn shadow-sm flex-grow-1 fw-bold"
                                                            data-bs-toggle="modal" data-bs-target="#cancelOrderModal"
                                                            data-order-id="{{ $order->order_id }}"
                                                            data-order-number="{{ $order->order_number }}"
                                                            data-url="{{ route('customer.orders.cancel', $order->order_id) }}">
                                                            Cancel
                                                        </button>
                                                    @elseif(in_array($order->status, ['approved', 'paid', 'processing', 'ready_for_pickup', 'for_delivery', 'completed']))
                                                        <a href="{{ route('customer.orders.receipt', $order->order_id) }}"
                                                            target="_blank"
                                                            class="btn btn-sm table-action-btn shadow-sm flex-grow-1 d-flex align-items-center justify-content-center fw-bold"
                                                            style="background-color: #0e2e45; color: #ffffff;">
                                                            <i class="bi bi-receipt me-1"></i> View Slip
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Table View -->
                        <div id="orderTable" class="card border-0 shadow-sm rounded-4 overflow-hidden data-table-card">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr class="bg-primary bg-opacity-10">
                                                <th class="ps-4 py-3 text-primary small text-uppercase fw-bold border-0">Order ID</th>
                                                <th class="py-3 text-primary small text-uppercase fw-bold border-0">Ordered For</th>
                                                {{-- No Date column: the order number carries its date (ORDR-YYYYMMDD-####). --}}
                                                <th class="py-3 text-primary small text-uppercase fw-bold border-0">Items</th>
                                                <th class="py-3 text-primary small text-uppercase fw-bold border-0">Total</th>
                                                <th class="py-3 text-primary small text-uppercase fw-bold border-0">Status</th>
                                                <th class="text-end pe-4 py-3 text-primary small text-uppercase fw-bold border-0">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="border-top-0">
                                            @foreach($orders as $order)
                                                @php
                                                    [$rowStatusBg, $rowStatusColor, $rowStatusIcon] = match ($order->status) {
                                                        'completed' => ['rgba(25, 135, 84, 0.12)', '#198754', 'bi-check-circle-fill'],
                                                        'approved' => ['rgba(13, 110, 253, 0.12)', '#0d6efd', 'bi-clipboard-check'],
                                                        'paid' => ['rgba(32, 201, 151, 0.15)', '#0f8a6a', 'bi-cash-coin'],
                                                        'processing' => ['rgba(13, 202, 240, 0.15)', '#087990', 'bi-arrow-repeat'],
                                                        'price_set' => ['rgba(253, 126, 20, 0.14)', '#b95900', 'bi-tag'],
                                                        'awaiting_pr' => ['rgba(108, 117, 125, 0.15)', '#5c636a', 'bi-file-earmark-text'],
                                                        'ready_for_pickup' => ['rgba(255, 193, 7, 0.18)', '#997404', 'bi-bag-check'],
                                                        'for_delivery' => ['rgba(111, 66, 193, 0.14)', '#6f42c1', 'bi-truck'],
                                                        'cancelled' => ['rgba(220, 53, 69, 0.12)', '#dc3545', 'bi-x-circle-fill'],
                                                        default => ['rgba(255, 193, 7, 0.18)', '#997404', 'bi-hourglass-split'],
                                                    };
                                                @endphp
                                                <tr class="order-row-wrapper"
                                                    data-order-number="{{ strtolower($order->order_number) }}"
                                                    data-status="{{ $order->status }}"
                                                    data-group="{{ \App\Models\Order::groupFor($order->status) }}"
                                                    data-created-at="{{ $order->created_at->toDateString() }}">
                                                    <td class="ps-4 py-3 fw-bold text-dark">#{{ $order->order_number }}</td>
                                                    <td>@include('partials.order-ordered-for')</td>
                                                    <td class="fw-bold text-dark">{{ $order->orderItems->sum('quantity') }}</td>
                                                    <td>
                                                        <div class="fw-bold text-primary">₱{{ number_format($order->total_amount, 2) }}</div>
                                                        @include('partials.order-price-note')
                                                    </td>
                                                    <td>
                                                        <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small fw-semibold"
                                                            style="background-color: {{ $rowStatusBg }}; color: {{ $rowStatusColor }};">
                                                            <i class="bi {{ $rowStatusIcon }}" style="font-size: 0.75rem;"></i>
                                                            {{ \App\Models\Order::statusLabel($order->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        <div class="d-inline-flex gap-2">
                                                            <button class="btn btn-light btn-sm table-action-btn px-3 fw-bold shadow-sm border" type="button"
                                                                data-bs-toggle="offcanvas"
                                                                data-bs-target="#orderDetails-{{ $order->order_id }}"
                                                                aria-controls="orderDetails-{{ $order->order_id }}">
                                                                <i class="bi bi-eye me-1 text-primary"></i>Details
                                                            </button>
                                                            @if($order->status == 'awaiting_pr')
                                                                <button type="button"
                                                                    class="btn btn-warning btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                                    data-bs-toggle="modal" data-bs-target="#prNumberModal"
                                                                    data-order-number="{{ $order->order_number }}"
                                                                    data-deadline="{{ $order->pr_deadline?->format('j M Y') }}"
                                                                    data-url="{{ route('customer.orders.prNumber', $order->order_id) }}">
                                                                    <i class="bi bi-file-earmark-text me-1"></i>PR Number
                                                                </button>
                                                            @elseif($order->awaitsCheckout())
                                                                <button type="button"
                                                                    class="btn btn-accent btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                                    data-bs-toggle="modal" data-bs-target="#checkoutOrderModal"
                                                                    data-order-number="{{ $order->order_number }}"
                                                                    data-total="₱{{ number_format($order->total_amount, 2) }}"
                                                                    data-deadline="{{ $order->checkout_deadline?->format('j M Y') }}"
                                                                    data-url="{{ route('customer.orders.checkout', $order->order_id) }}">
                                                                    <i class="bi bi-bag-check me-1"></i>Check Out
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-outline-danger btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                                    data-bs-toggle="modal" data-bs-target="#declineOrderModal"
                                                                    data-order-number="{{ $order->order_number }}"
                                                                    data-total="₱{{ number_format($order->total_amount, 2) }}"
                                                                    data-url="{{ route('customer.orders.decline', $order->order_id) }}">
                                                                    <i class="bi bi-x-lg me-1"></i>Decline
                                                                </button>
                                                            @elseif($order->status == 'pending')
                                                                <button type="button"
                                                                    class="btn btn-outline-danger btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                                    data-bs-toggle="modal" data-bs-target="#cancelOrderModal"
                                                                    data-order-id="{{ $order->order_id }}"
                                                                    data-order-number="{{ $order->order_number }}"
                                                                    data-url="{{ route('customer.orders.cancel', $order->order_id) }}">
                                                                    <i class="bi bi-x-lg me-1"></i>Cancel
                                                                </button>
                                                            @elseif(in_array($order->status, ['approved', 'paid', 'processing', 'ready_for_pickup', 'for_delivery', 'completed']))
                                                                {{-- Same action the card view offers, so the two
                                                                     layouts of this page stay in step. --}}
                                                                <a href="{{ route('customer.orders.receipt', $order->order_id) }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm table-action-btn px-3 fw-bold shadow-sm"
                                                                    style="background-color: #0e2e45; color: #ffffff;">
                                                                    <i class="bi bi-receipt me-1"></i>Slip
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <div class="mb-4">
                                <i class="bi bi-bag-x text-muted display-1 opacity-25"></i>
                            </div>
                            <h4 class="fw-bold text-dark">No orders found</h4>
                            <p class="text-muted">You haven't placed any orders yet.</p>
                            <a href="{{ route('customer.shop') }}"
                                class="btn btn-primary rounded-pill px-5 fw-bold mt-3 shadow-sm">
                                Start Shopping
                            </a>
                        </div>
                    @endif

                </div>
            </div>
        </main>
    </div>
    </div>

    {{-- Order Details Right Drawer (one per order) --}}
    @if($orders->count() > 0)
        @each('customer.order.components.details-drawer', $orders, 'order')
    @endif

    @include('customer.order.components.cancel-modal')
    @include('customer.order.components.pr-number-modal')
    @include('customer.order.components.checkout-modal')
    @include('customer.order.components.decline-modal')

    @push('scripts')
        <script>
            // Arriving from an "order status changed" notification, which links to
            // #order-{id}: open that order's details drawer straight away.
            document.addEventListener('DOMContentLoaded', function () {
                var match = /^#order-(\d+)$/.exec(window.location.hash || '');
                if (!match) return;

                var drawer = document.getElementById('orderDetails-' + match[1]);
                if (drawer && window.bootstrap) {
                    bootstrap.Offcanvas.getOrCreateInstance(drawer).show();
                }
            });
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Order search, status & date filter
                var searchInput = document.getElementById('orderSearchInput');
                var statusFilter = document.getElementById('orderStatusFilter');
                var dateFilter = document.getElementById('orderDateFilter');
                var resetBtn = document.getElementById('orderFilterReset');
                var noResults = document.getElementById('orderNoResults');
                var grid = document.getElementById('orderGrid');
                var groupTabs = document.querySelectorAll('[data-group-tab]');
                var activeGroup = '';

                function matchesDateRange(dateStr, range) {
                    if (!range || !dateStr) return true;
                    var d = new Date(dateStr + 'T00:00:00');
                    var today = new Date();
                    today.setHours(0, 0, 0, 0);
                    if (range === 'today') {
                        return d.getTime() === today.getTime();
                    }
                    if (range === 'week') {
                        var day = today.getDay(); // 0 = Sun
                        var weekStart = new Date(today);
                        weekStart.setDate(today.getDate() - day);
                        return d >= weekStart && d <= today;
                    }
                    if (range === 'month') {
                        return d.getFullYear() === today.getFullYear()
                            && d.getMonth() === today.getMonth();
                    }
                    return true;
                }

                function applyOrderFilters() {
                    if (!grid) return;
                    var term = (searchInput.value || '').trim().toLowerCase();
                    var status = statusFilter.value || '';
                    var range = dateFilter.value || '';
                    var items = document.querySelectorAll('.order-card-wrapper, .order-row-wrapper');
                    var visibleCards = 0;

                    items.forEach(function (item) {
                        var matchesTerm = !term || (item.dataset.orderNumber || '').indexOf(term) !== -1;
                        var matchesGroup = !activeGroup || item.dataset.group === activeGroup;
                        var matchesStatus = !status || item.dataset.status === status;
                        var matchesDate = matchesDateRange(item.dataset.createdAt, range);
                        if (matchesGroup && matchesTerm && matchesStatus && matchesDate) {
                            item.classList.remove('d-none');
                            if (item.classList.contains('order-card-wrapper')) visibleCards++;
                        } else {
                            item.classList.add('d-none');
                        }
                    });

                    var filtersActive = activeGroup !== '' || term !== '' || status !== '' || range !== '';
                    noResults.classList.toggle('d-none', visibleCards !== 0 || !filtersActive);
                }

                function selectGroup(key) {
                    activeGroup = key;
                    groupTabs.forEach(function (tab) {
                        var on = tab.dataset.groupTab === key;
                        tab.classList.toggle('active', on);
                        tab.setAttribute('aria-pressed', on ? 'true' : 'false');
                    });
                    applyOrderFilters();
                }

                // A tab is the category; a status picked under another one would
                // only empty the list, so switching tabs clears it.
                groupTabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        if (statusFilter) statusFilter.value = '';
                        selectGroup(tab.dataset.groupTab);
                    });
                });

                if (searchInput) searchInput.addEventListener('input', applyOrderFilters);
                if (statusFilter) statusFilter.addEventListener('change', applyOrderFilters);
                if (dateFilter) dateFilter.addEventListener('change', applyOrderFilters);
                if (resetBtn) resetBtn.addEventListener('click', function () {
                    searchInput.value = '';
                    statusFilter.value = '';
                    dateFilter.value = '';
                    selectGroup('');
                });

                // Grid / Table view toggle
                var viewToggleBtns = document.querySelectorAll('.order-view-btn');
                var orderTable = document.getElementById('orderTable');
                var STORAGE_KEY = 'customerOrderView';

                function setOrderView(mode) {
                    if (!grid || !orderTable) return;
                    var isGrid = mode !== 'table';
                    grid.classList.toggle('d-none', !isGrid);
                    orderTable.classList.toggle('d-none', isGrid);
                    viewToggleBtns.forEach(function (btn) {
                        btn.classList.toggle('active', btn.dataset.view === (isGrid ? 'grid' : 'table'));
                    });
                    try { localStorage.setItem(STORAGE_KEY, isGrid ? 'grid' : 'table'); } catch (e) {}
                }

                viewToggleBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        setOrderView(btn.dataset.view);
                    });
                });

                try {
                    var saved = localStorage.getItem(STORAGE_KEY);
                    setOrderView(saved === 'grid' ? 'grid' : 'table');
                } catch (e) {
                    setOrderView('table');
                }

                // Bootstrap tooltip init for any data-bs-toggle="tooltip"
                if (window.bootstrap && bootstrap.Tooltip) {
                    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
                        new bootstrap.Tooltip(el);
                    });
                }

                var cancelModal = document.getElementById('cancelOrderModal');
                if (cancelModal) {
                    cancelModal.addEventListener('show.bs.modal', function (event) {
                        // Button that triggered the modal
                        var button = event.relatedTarget;
                        // Extract info from data-bs-* attributes
                        var orderNumber = button.getAttribute('data-order-number');
                        var cancelUrl = button.getAttribute('data-url');

                        // Update the modal's content.
                        var modalOrderNumberSpan = cancelModal.querySelector('#cancelOrderNumber');
                        var modalForm = cancelModal.querySelector('#cancelOrderForm');

                        modalOrderNumberSpan.textContent = '#' + orderNumber;
                        modalForm.action = cancelUrl;
                    });
                }
            });
        </script>
    @endpush
@endsection