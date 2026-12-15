@extends('layout.app')

@section('content')
    <div class="d-flex vh-100" style="background-color: #f8f9fa; overflow: hidden;">
        <!-- Desktop Sidebar -->
        <aside class="d-none d-md-block border-end border-white border-opacity-10 shadow-sm position-fixed top-0 start-0 h-100"
            style="width: 280px; z-index: 1040;">
            @include('admin.partials.sidebar')
        </aside>

        <!-- Spacer for fixed sidebar -->
        <div class="d-none d-md-block sidebar-spacer flex-shrink-0" style="width: 280px;"></div>

        <!-- Mobile Sidebar (Offcanvas) -->
        <div class="offcanvas offcanvas-start border-0" tabindex="-1" id="adminSidebarOffcanvas"
            aria-labelledby="adminSidebarOffcanvasLabel" style="width: 280px; background-color: #0e2e45;">
            <div class="offcanvas-body p-0 overflow-hidden">
                @include('admin.partials.sidebar')
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-grow-1 d-flex flex-column" style="background-color: #f1f4f8; overflow: hidden;">
            <!-- Top Navbar -->
            <header class="flex-shrink-0 bg-white shadow-sm" style="z-index: 1042;">
                @include('admin.partials.navbar')
            </header>

            <!-- Page Content -->
            <main class="flex-grow-1 p-3 p-md-4" style="overflow-y: auto;">
                <div class="container-fluid">

                    {{-- The directory by category (the panel: Upcoming, Ongoing, Pickup, For Delivery). --}}
                    @include('partials.order-group-tabs', ['route' => 'admin.orders.index'])

                    <!-- Filters, Search & Actions -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-3">
                            <form id="orderFilterForm" method="GET" action="{{ route('admin.orders.index') }}"
                                class="row g-2 align-items-center">
                                <input type="hidden" name="per_page" value="{{ $perPage }}">
                                <input type="hidden" name="group" value="{{ $group }}">

                                <!-- Search: inline on desktop; icon-triggered dropdown on mobile. -->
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
                                            <input type="text" name="search" value="{{ $search }}" autocomplete="off"
                                                class="form-control border-start-0 rounded-end-2 ps-0"
                                                placeholder="Search by Order ID, Receipt No, Customer, or Office...">
                                        </div>
                                    </div>
                                </div>

                                <!-- Status + Date filters: inline on desktop; behind a filter icon on mobile. -->
                                <div class="col-auto dropdown filter-dd">
                                    <button type="button"
                                        class="btn btn-light rounded-2 d-lg-none filter-toggle"
                                        data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                        aria-expanded="false" title="Filters">
                                        <i class="bi bi-funnel text-primary"></i>
                                    </button>
                                    <div class="dropdown-menu filter-menu border-0 shadow p-2 p-lg-0">
                                        <div class="d-flex flex-column flex-lg-row gap-2">
                                            <select name="status" autocomplete="off" class="form-select rounded-2 w-100"
                                                onchange="document.getElementById('orderFilterForm').submit()">
                                                <option value="">All Statuses</option>
                                                @foreach($group !== '' ? \App\Models\Order::GROUPS[$group]['statuses'] : \App\Models\Order::STATUSES as $s)
                                                    <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>
                                                        {{ \App\Models\Order::statusLabel($s) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="date" autocomplete="off" class="form-select rounded-2 w-100"
                                                onchange="document.getElementById('orderFilterForm').submit()">
                                                <option value="">All Time</option>
                                                <option value="today" {{ $date === 'today' ? 'selected' : '' }}>Today</option>
                                                <option value="week" {{ $date === 'week' ? 'selected' : '' }}>This Week</option>
                                                <option value="month" {{ $date === 'month' ? 'selected' : '' }}>This Month</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-auto d-flex gap-2">
                                    <a href="{{ route('admin.orders.index') }}"
                                        class="btn btn-light rounded-2 flex-shrink-0" data-bs-toggle="tooltip"
                                        title="Reset filters">
                                        <i class="bi bi-arrow-clockwise text-primary"></i>
                                    </a>
                                    {{-- The export carries the filters the list is showing, so the
                                         file holds the same orders as the screen — every page. --}}
                                    @php $exportQuery = array_filter(compact('search', 'status', 'date', 'group'), fn ($value) => $value !== ''); @endphp
                                    <div class="dropdown">
                                        <button type="button"
                                            class="btn btn-primary d-flex align-items-center justify-content-center gap-2 rounded-2 px-3 dropdown-toggle"
                                            data-bs-toggle="dropdown" aria-expanded="false" title="Export">
                                            <i class="bi bi-download small"></i>
                                            <span class="small fw-bold d-none d-lg-inline">Export</span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                            <li><h6 class="dropdown-header">Export the orders shown</h6></li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.orders.export', ['format' => 'pdf'] + $exportQuery) }}">
                                                    <i class="bi bi-file-earmark-pdf text-danger"></i>PDF
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.orders.export', ['format' => 'docx'] + $exportQuery) }}">
                                                    <i class="bi bi-file-earmark-word text-primary"></i>Word
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.orders.export', ['format' => 'csv'] + $exportQuery) }}">
                                                    <i class="bi bi-file-earmark-spreadsheet text-success"></i>Excel (CSV)
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Orders Table -->
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden data-table-card">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="bg-primary bg-opacity-10">
                                            <th class="ps-4 py-3 text-primary small text-uppercase fw-bold border-0">
                                                Order ID</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">Receipt No
                                            </th>
                                            {{-- Also carries who the order is for, under the email:
                                                 a column of its own no longer fits a laptop screen. --}}
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">Customer
                                            </th>
                                            {{-- No Date column: the order number carries its date (ORDR-YYYYMMDD-####). --}}
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">Items</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">Total</th>
                                            <th class="py-3 text-primary small text-uppercase fw-bold border-0">Status</th>
                                            <th
                                                class="text-end pe-4 py-3 text-primary small text-uppercase fw-bold border-0">
                                                Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="border-top-0">
                                        @forelse($orders as $order)
                                            @php
                                                $customCount = $order->orderItems->whereNotNull('custom_design_id')->count();
                                            @endphp
                                            <tr>
                                                <td class="ps-4 py-3 fw-bold text-dark">
                                                    #{{ $order->order_number }}
                                                    @if($customCount > 0)
                                                        <span class="ms-1 text-primary" title="Contains Customized Items">
                                                            <i class="bi bi-palette-fill" style="font-size: 0.75rem;"></i>
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($order->payment_reference)
                                                        <span class="font-monospace small text-muted">
                                                            {{ $order->payment_reference }}
                                                        </span>
                                                        @if($order->acceptsPayment())
                                                            {{-- A typo on the receipt should not be permanent. --}}
                                                            <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-muted btn-record-payment"
                                                                title="Correct the receipt number"
                                                                data-bs-toggle="modal" data-bs-target="#recordPaymentModal"
                                                                data-order-number="{{ $order->order_number }}"
                                                                data-receipt="{{ $order->payment_reference }}"
                                                                data-url="{{ route('admin.orders.recordPayment', $order->order_id) }}">
                                                                <i class="bi bi-pencil-square"></i>
                                                            </button>
                                                        @endif
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="rounded-circle fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                                            style="width: 36px; height: 36px; background-color: #0e2e45; color: #ffc508; font-size: 0.78rem; letter-spacing: 0.02em;">
                                                            {{ strtoupper(substr($order->user->fullname ?? 'G', 0, 2)) }}
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark small mb-0">
                                                                {{ $order->user->fullname ?? 'Guest' }}
                                                            </div>
                                                            {{-- May break before the @ when the column is tight, so
                                                                 an address never pushes the table off the screen. --}}
                                                            @php
                                                                $email = (string) ($order->user->email ?? '');
                                                                [$emailUser, $emailDomain] = str_contains($email, '@') ? explode('@', $email, 2) : [$email, null];
                                                            @endphp
                                                            <small class="text-muted">{{ $emailUser }}@if($emailDomain !== null)<wbr>{{ '@' . $emailDomain }}@endif</small>
                                                            <div class="mt-1">@include('partials.order-ordered-for')</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="fw-bold text-dark">{{ $order->orderItems->count() }}</td>
                                                <td>
                                                    <div class="fw-bold text-primary">₱{{ number_format($order->total_amount, 2) }}</div>
                                                    @include('partials.order-price-note')
                                                </td>
                                                <td>
                                                    @php
                                                        [$statusBg, $statusColor, $statusIcon] = match ($order->status) {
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
                                                    <span
                                                        class="order-status-pill d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small fw-semibold"
                                                        style="background-color: {{ $statusBg }}; color: {{ $statusColor }};">
                                                        <i class="bi {{ $statusIcon }}" style="font-size: 0.75rem;"></i>
                                                        {{ \App\Models\Order::statusLabel($order->status) }}
                                                        {{-- An approved PAXS order is waiting on the customer to
                                                             pay; say so in the badge rather than on a second line. --}}
                                                        @if($order->isAwaitingPayment())
                                                            <span class="fw-normal opacity-75">(Awaiting payment)</span>
                                                        @endif
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4 order-actions">
                                                    @php
                                                        $orderItemsJson = json_encode($order->orderItems()->with(['product', 'customDesign', 'productVariant.color'])->get());
                                                        $orderJson = json_encode($order);
                                                    @endphp
                                                    {{-- One line, spaced by the gap rather than per-button margins. --}}
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                    @if($order->status == 'pending')
                                                        <button class="btn btn-primary btn-sm table-action-btn px-3 fw-bold shadow-sm btn-review-order"
                                                            data-bs-toggle="modal" data-bs-target="#reviewOrderModal"
                                                            data-order="{{ $orderJson }}"
                                                            data-items="{{ $orderItemsJson }}">
                                                            <i class="bi bi-clipboard-check me-1"></i>Review
                                                        </button>
                                                    @elseif($order->status == 'awaiting_pr')
                                                        {{-- Nothing to review yet. Closing it early is the only
                                                             call an admin can make before the window runs out. --}}
                                                        <span class="badge bg-light text-muted border table-action-btn px-3 py-2 fw-semibold small">
                                                            <i class="bi bi-clock-history me-1"></i>PR due {{ $order->pr_deadline?->format('j M') ?? '—' }}
                                                        </span>
                                                        <button class="btn btn-outline-danger btn-sm table-action-btn px-3 fw-bold shadow-sm btn-close-pr"
                                                            data-bs-toggle="modal" data-bs-target="#closePrModal"
                                                            data-order-number="{{ $order->order_number }}"
                                                            data-url="{{ route('admin.orders.closePr', $order->order_id) }}">
                                                            <i class="bi bi-x-lg me-1"></i>Close
                                                        </button>
                                                    @else
                                                        @if($order->isAwaitingPayment())
                                                            {{-- The customer pays at PAXS against the slip;
                                                                 recording the receipt number is what lets staff
                                                                 start production. --}}
                                                            <button class="btn btn-warning btn-sm table-action-btn px-3 fw-bold shadow-sm btn-record-payment"
                                                                data-bs-toggle="modal" data-bs-target="#recordPaymentModal"
                                                                data-order-number="{{ $order->order_number }}"
                                                                data-receipt=""
                                                                data-url="{{ route('admin.orders.recordPayment', $order->order_id) }}">
                                                                <i class="bi bi-cash-coin me-1"></i>Record Payment
                                                            </button>
                                                        @endif
                                                        @if($order->isPurchaseRequest() && in_array($order->status, ['approved', 'processing']))
                                                            {{-- The paperwork is what moves a PR order: the NOA
                                                                 starts production, the PO releases delivery. --}}
                                                            @php $docType = $order->status === 'approved' ? 'noa' : 'po'; @endphp
                                                            <button class="btn btn-warning btn-sm table-action-btn px-3 fw-bold shadow-sm btn-upload-doc"
                                                                data-bs-toggle="modal" data-bs-target="#uploadDocModal"
                                                                data-order-number="{{ $order->order_number }}"
                                                                data-doc-type="{{ $docType }}"
                                                                data-url="{{ route('admin.orders.documents.upload', [$order->order_id, $docType]) }}">
                                                                <i class="bi bi-upload me-1"></i>Upload {{ strtoupper($docType) }}
                                                            </button>
                                                        @endif
                                                        @foreach(['noa' => $order->noa_path, 'po' => $order->po_path] as $type => $path)
                                                            @if($path)
                                                                {{-- Served through the admin route, never a public URL. --}}
                                                                <a href="{{ route('admin.orders.documents.show', [$order->order_id, $type]) }}"
                                                                    target="_blank"
                                                                    class="btn btn-light btn-sm table-action-btn px-3 fw-bold shadow-sm border">
                                                                    <i class="bi bi-file-earmark-text me-1 text-primary doc-link-icon"></i>{{ strtoupper($type) }}
                                                                </a>
                                                            @endif
                                                        @endforeach
                                                        @if(in_array($order->status, ['price_set', 'approved', 'paid', 'processing', 'ready_for_pickup', 'for_delivery']))
                                                            {{-- Past review but not yet handed over: cancelling here
                                                                 returns the stock and the materials it consumed
                                                                 (or, waiting on checkout, set aside). --}}
                                                            {{-- The label hides when the table is short of room;
                                                                 the title still says what the icon does. --}}
                                                            <button class="btn btn-outline-danger btn-sm table-action-btn px-3 fw-bold shadow-sm btn-review-order collapses-to-icon"
                                                                data-bs-toggle="modal" data-bs-target="#reviewOrderModal"
                                                                data-mode="cancel"
                                                                data-order="{{ $orderJson }}"
                                                                data-items="{{ $orderItemsJson }}"
                                                                title="Cancel order" aria-label="Cancel order">
                                                                <i class="bi bi-x-lg"></i><span class="action-label ms-1">Cancel</span>
                                                            </button>
                                                        @endif
                                                        <button class="btn btn-light btn-sm table-action-btn px-3 fw-bold shadow-sm border collapses-to-icon"
                                                            data-bs-toggle="modal" data-bs-target="#viewOrderModal"
                                                            data-order="{{ $orderJson }}"
                                                            data-items="{{ $orderItemsJson }}"
                                                            title="View order" aria-label="View order">
                                                            <i class="bi bi-eye text-primary"></i><span class="action-label ms-1">View</span>
                                                        </button>
                                                    @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-5 text-muted">
                                                    <i class="bi bi-inbox display-6 d-block mb-3 opacity-50"></i>
                                                    No orders found.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <!-- Pagination sits INSIDE .table-responsive, so it
                                     rides the table's single horizontal scrollbar. -->
                                <div
                                    class="pagination-bar border-top d-flex justify-content-between align-items-center gap-2 p-3">
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <label for="perPageSelect" class="text-muted small mb-0">Rows per page:</label>
                                        <select id="perPageSelect" class="form-select form-select-sm rounded-pill w-auto"
                                            data-per-page="per_page">
                                            @foreach([10, 25, 50, 100] as $size)
                                                <option value="{{ $size }}" {{ $perPage == $size ? 'selected' : '' }}>
                                                    {{ $size }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <span class="text-muted small text-nowrap">
                                            Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of
                                            {{ $orders->total() }} entries
                                        </span>
                                    </div>
                                    <nav class="flex-shrink-0">
                                        {{ $orders->links() }}
                                    </nav>
                                </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    @include('auth.modal-logout')
    @include('admin.order.components.review-modal')
    @include('admin.order.components.view-modal')
    @include('admin.order.components.pr-documents-modal')
    @include('admin.order.components.record-payment-modal')

    <style>
        /* Laravel's paginator spreads its summary and page links apart with
           justify-content-between, stranding a gap inside our own bar. Sit
           them side by side instead. */
        .pagination-bar nav > div[class*="d-sm-flex"] {
            flex: 0 0 auto !important;
            justify-content: flex-end !important;
            gap: 0.75rem;
        }
        .pagination-bar nav p { margin-bottom: 0; }
        .pagination-bar .pagination { margin-bottom: 0; }

        /* ============================================
           Orders table: status and actions on one line
           ============================================
           A row's actions read as one toolbar. Left to wrap, View dropped
           onto a line of its own under Record Payment and Cancel, and the
           status pill broke "(Awaiting payment)" in two. How much room there
           is depends on the table, not the screen (the sidebar collapses),
           so the steps below are container queries. They are desktop only:
           a phone keeps its one-line, swipe-sideways table (see below). */
        .data-table-card .table-responsive { container-type: inline-size; }
        .order-actions,
        .order-status-pill { white-space: nowrap; }

        @media (min-width: 992px) {
            /* Short of room: "(Awaiting payment)" drops under "Approved"
               whole, rather than the actions wrapping. */
            @container (max-width: 1279.98px) {
                .order-status-pill { flex-wrap: wrap; row-gap: 0 !important; }
            }

            /* A small laptop: Cancel and View go to their icons (the title
               says which), and the NOA / PO links keep their name but lose
               the file icon, so the actions still fit on their line. */
            @container (max-width: 1159.98px) {
                .order-actions .action-label { display: none; }
                .order-actions .collapses-to-icon {
                    padding-left: .6rem !important;
                    padding-right: .6rem !important;
                }
                .order-actions .doc-link-icon { display: none; }
            }

            /* Narrower still (a 1280 screen): the actions may break between
               buttons, never inside one, rather than push the table off the
               screen. */
            @container (max-width: 999.98px) {
                .order-actions > div { flex-wrap: wrap; justify-content: flex-end; }
            }
        }


        /* ============================================
           Order Review Modal Theme (mirrors product modal)
           ============================================ */
        .order-modal .modal-content { border-radius: 18px; }

        .order-modal-header {
            background: linear-gradient(135deg, #05111a 0%, #0e2e45 100%);
            padding: 18px 24px;
            position: relative;
        }
        .order-modal-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 197, 8, 0.3), transparent);
        }
        .order-eyebrow {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255, 197, 8, 0.85);
        }
        .order-eyebrow-divider { color: rgba(255, 255, 255, 0.2); font-weight: 300; }

        .order-close-btn {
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
        }
        .order-close-btn:hover {
            background: rgba(255, 197, 8, 0.12);
            color: #ffc508;
            border-color: rgba(255, 197, 8, 0.3);
        }

        .order-section-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6c757d;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .order-field-input {
            background-color: #f8f9fa !important;
            border: 1px solid transparent !important;
            border-radius: 10px !important;
            transition: all 0.2s ease;
            padding: 0.6rem 0.85rem;
        }
        .order-field-input:focus {
            background-color: #fff !important;
            border-color: #ffc508 !important;
            box-shadow: 0 0 0 3px rgba(255, 197, 8, 0.12) !important;
        }

        .order-modal-footer {
            background-color: #fff;
            padding: 16px 24px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .order-btn-cancel {
            background-color: #f1f4f8;
            border: 1px solid #e9ecef;
            color: #6c757d;
            font-weight: 600;
        }
        .order-btn-cancel:hover {
            background-color: #e9ecef;
            color: #0e2e45;
        }
        .order-btn-save {
            background-color: #0e2e45;
            border: 1px solid #0e2e45;
            color: #fff;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .order-btn-save:hover {
            background-color: #ffc508;
            border-color: #ffc508;
            color: #0e2e45;
        }

        /* Reason quick-pick chips */
        .order-reason-chip {
            background-color: #f1f4f8;
            border: 1px solid #e9ecef;
            color: #6c757d;
            font-size: 0.7rem;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-weight: 600;
            transition: all 0.15s ease;
        }
        .order-reason-chip:hover {
            background-color: #0e2e45;
            border-color: #0e2e45;
            color: #ffc508;
        }

        /* ============================================
           Mobile responsiveness ( < lg / 992px )
           See ResponsiveMobileNote.md
           ============================================ */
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
            .filter-dd .filter-menu .form-select { width: auto !important; }
        }
        @media (max-width: 991.98px) {
            .search-dd .dropdown-menu.search-menu {
                width: min(82vw, 360px);
            }
            .filter-dd .dropdown-menu.filter-menu {
                width: min(82vw, 320px);
            }

            /* Edge-to-edge scrollable table; pagination shares its scroll. */
            .data-table-card {
                margin-left: -0.75rem;
                margin-right: -0.75rem;
                border-radius: 0 !important;
            }
            .data-table-card .table {
                min-width: 920px;
            }
            .data-table-card .table th,
            .data-table-card .table td {
                white-space: nowrap;
            }
            .data-table-card .table th:nth-child(3),
            .data-table-card .table td:nth-child(3) {
                min-width: 200px;
            }
            .pagination-bar {
                flex-wrap: nowrap;
                min-width: 920px;
            }
            .pagination-bar .pagination {
                --bs-pagination-padding-x: 0.5rem;
                --bs-pagination-padding-y: 0.25rem;
                --bs-pagination-font-size: 0.8rem;
                margin-bottom: 0;
            }

            /* Smaller modal type + spacing on phones (review / view / 3D). */
            .modal-title { font-size: 1rem; }
            .modal-body { font-size: 0.85rem; }
            .modal .form-label,
            .modal .form-control,
            .modal .form-select,
            .modal .input-group-text,
            .modal .btn,
            .modal small,
            .modal .small { font-size: 0.8rem; }
            .modal .order-section-title { font-size: 0.62rem; }
            .order-modal .modal-dialog { margin: 0.5rem; }
            .order-modal-header { padding: 14px 16px; }
            .order-modal .modal-body.p-4 { padding: 1rem !important; }

            /* Footer: 3 pill buttons (Close / Reject / Approve) can't sit on
               one phone row — stack them full-width with good tap targets. */
            .order-modal-footer {
                padding: 12px 16px;
                flex-direction: column;
                align-items: stretch;
            }
            .order-modal-footer > .btn,
            .order-modal-footer #actionButtons,
            .order-modal-footer #confirmCancelButton {
                width: 100%;
            }
            .order-modal-footer #actionButtons,
            .order-modal-footer #confirmCancelButton {
                flex-direction: column;
            }
            .order-modal-footer .btn { width: 100%; }

            /* In-modal tables (Stock Availability / Order Items): their
               wrapper has .overflow-hidden which !important-kills
               table-responsive's scroll. Restore it and keep columns from
               squishing so it swipes inside the narrow modal. */
            .modal-table-scroll {
                overflow-x: auto !important;
            }
            .modal-table {
                min-width: 520px;
            }
            .modal-table th,
            .modal-table td {
                white-space: nowrap;
            }

            /* 3D design popup: two fixed-height panels stacked = a huge
               modal. Shrink them to phone-friendly heights. */
            #designDetailPopup #admin-three-container { height: 420px !important; }
            #designDetailPopup .design-charges-box { height: auto !important; max-height: 200px; }
        }

        /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
        [data-bs-theme="dark"] .order-section-title { color: var(--fl-text-muted); border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .order-field-input { background-color: var(--fl-surface-2) !important; }
        [data-bs-theme="dark"] .order-field-input:focus { background-color: var(--fl-surface) !important; }
        [data-bs-theme="dark"] .order-modal-footer { background-color: var(--fl-surface); border-top: 1px solid rgba(255, 255, 255, 0.1); }
        [data-bs-theme="dark"] .order-btn-cancel { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--fl-text-muted); }
        [data-bs-theme="dark"] .order-btn-cancel:hover { background-color: var(--fl-surface-3); color: #95c6e9; }
        [data-bs-theme="dark"] .order-reason-chip { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--fl-text-muted); }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const reviewModal = document.getElementById('reviewOrderModal');
            if (reviewModal) {
                reviewModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const order = JSON.parse(button.getAttribute('data-order'));
                    const items = JSON.parse(button.getAttribute('data-items'));

                    const mode = button.getAttribute('data-mode') === 'cancel' ? 'cancel' : 'review';

                    const form = document.getElementById('reviewOrderForm');
                    form.action = mode === 'cancel'
                        ? `/admin/orders/${order.order_id}/cancel`
                        : `/admin/orders/${order.order_id}/review`;

                    setReviewMode(mode);
                    // An order submitted for approval gets its price set, not approved.
                    setReviewFlow(!!order.price_first);

                    document.getElementById('reviewOrderNumber').textContent = '#' + order.order_number;
                    document.getElementById('reviewCustomerName').textContent = order.user ? (order.user.fullname || order.user.name || 'Guest') : 'Guest';
                    document.getElementById('reviewOrderedFor').textContent = order.ordered_for || 'Personal';
                    document.getElementById('reviewChannel').textContent = order.channel_label || 'PAXS';
                    document.getElementById('reviewUpdates').textContent = order.updates_via || 'Email';

                    const tbody = document.getElementById('reviewItemsBody');
                    tbody.innerHTML = '';

                    // Keyed by row so the Design Inspection popup can find the
                    // design without threading a recipe through an HTML attribute.
                    window.reviewDesignsByIndex = {};

                    items.forEach((item, itemIndex) => {
                        const product = item.product || {};
                        // A line for a size-and-colour cell is checked against
                        // that cell, not the product's total: fifty shirts in
                        // stock is no help if none of them is a Navy 5XL.
                        const variant = item.product_variant || item.productVariant || null;
                        const stock = variant ? (variant.stock ?? 0) : (product.stock ?? 0);
                        const variantLabel = variant && variant.label ? variant.label : '';
                        const isAvailable = stock >= item.quantity;
                        const design = item.custom_design || item.customDesign;
                        const isCustom = !!(item.custom_design_id && design);
                        const imgSrc = (isCustom && design.snapshot) ? design.snapshot : (product.image_url ? product.image_url : '/img/FABLAB-LOGO.png');
                        const customBadge = isCustom
                            ? '<span class="badge ms-1" style="background-color: rgba(255, 197, 8, 0.18); color: #997404; font-size: 0.55rem; vertical-align: middle;">TAILORED</span>'
                            : '<span class="badge ms-1" style="background-color: rgba(108, 117, 125, 0.12); color: #6c757d; font-size: 0.55rem; vertical-align: middle;">STANDARD</span>';

                        // Only a tailored line has a model to inspect. A plain
                        // one's photo is all there is to it, and the thumbnail
                        // already shows that.
                        const thumbHtml = isCustom
                            ? `<div class="rounded border bg-white p-1 me-2 review-item-thumb" style="width: 40px; height: 40px;"
                                    data-item-index="${itemIndex}" title="Inspect the design in 3D" role="button" tabindex="0">
                                    <img src="${imgSrc}" class="w-100 h-100 object-fit-cover rounded" alt="">
                                </div>`
                            : `<div class="rounded border bg-white p-1 me-2" style="width: 40px; height: 40px;">
                                    <img src="${imgSrc}" class="w-100 h-100 object-fit-cover rounded" alt="">
                                </div>`;

                        const row = `
                            <tr>
                                <td class="ps-3 py-2">
                                    <div class="d-flex align-items-center">
                                        ${thumbHtml}
                                        <div>
                                            <div class="fw-bold text-dark small">${product.name ?? '-'}${customBadge}</div>
                                            <div class="text-muted font-monospace" style="font-size: 0.7rem;">SKU: ${product.sku ?? '-'}${variantLabel ? ' · <span class="font-sans-serif fw-semibold text-dark">' + variantLabel + '</span>' : ''}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center fw-bold text-dark">${item.quantity}</td>
                                <td class="text-center fw-bold ${stock < item.quantity ? 'text-danger' : 'text-success'}">${stock}</td>
                                <td class="text-end pe-3">
                                    ${isAvailable
                                        ? '<span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small fw-semibold" style="background-color: rgba(25,135,84,0.12); color: #198754;"><i class="bi bi-check-circle-fill" style="font-size:.7rem;"></i>Available</span>'
                                        : '<span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small fw-semibold" style="background-color: rgba(220,53,69,0.12); color: #dc3545;"><i class="bi bi-x-circle-fill" style="font-size:.7rem;"></i>Insufficient</span>'}
                                </td>
                            </tr>
                        `;
                        tbody.innerHTML += row;

                        if (isCustom) {
                            // The popup picks which model to build off the name.
                            design.product_name = product.name || '';
                            window.reviewDesignsByIndex[itemIndex] = design;
                        }
                    });

                    // Each line at the price the customer saw, for the admin to
                    // confirm or correct. Nothing to price when cancelling, and
                    // no inputs means no prices ride along with the cancel.
                    if (mode === 'cancel') {
                        document.getElementById('reviewPriceBody').replaceChildren();
                    } else {
                        fillPriceConfirmation(items);
                    }

                    // The finished-goods table above says whether there is a
                    // mug to sell. This says whether there is what it takes to
                    // make the one they designed — the customization draws ink
                    // and dye the product's own bill of materials never
                    // mentions. Only worth showing while approving; cancelling
                    // puts materials back rather than taking them.
                    const materialsPanel = document.getElementById('reviewMaterialsPanel');
                    if (mode === 'cancel') {
                        materialsPanel.classList.add('d-none');
                    } else {
                        // Editable: the admin is looking at the design and is
                        // the only person who gets to correct the estimate.
                        fetchOrderMaterials(
                            'reviewMaterialsPanel',
                            @json(route('admin.orders.materials', ':id')).replace(':id', order.order_id),
                            true
                        );
                    }
                });
            }
        });
    </script>

    @push('scripts')
        <!-- Three.js Libraries -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>

        <!-- Customizer Core Logic (Excluding UI Handlers) -->
        <script src="{{ asset('js/customizer/state.js') }}"></script>
        <script src="{{ asset('js/customizer/core.js') }}"></script>
        <script src="{{ asset('js/customizer/models/mug.js') }}"></script>
        <script src="{{ asset('js/customizer/models/t-shirt.js') }}"></script>
        <script src="{{ asset('js/customizer/models/polo.js') }}"></script>
        <script src="{{ asset('js/customizer/models/shorts.js') }}"></script>
        <script src="{{ asset('js/customizer/models/umbrella.js') }}"></script>
        <script src="{{ asset('js/customizer/models/bag.js') }}"></script>
        <script src="{{ asset('js/customizer/rendering.js') }}"></script>
        <script src="{{ asset('js/customizer/persistence.js') }}"></script>

        @include('partials.customizer-textures')

        <script>
            /**
             * Itemised customization charges, priced server-side by
             * App\Models\CustomDesign. Each uploaded image is its own line
             * because its fee follows the size it is printed at.
             */
            function renderDesignCharges(lines) {
                const $box = $('#detailPopupCharges');
                lines = Array.isArray(lines) ? lines : [];

                if (!lines.length) {
                    $box.html('<div class="text-muted fst-italic">No extra charges — base price only.</div>');
                    return;
                }

                const peso = value => '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const escape = text => $('<div>').text(text ?? '').html();
                const total = lines.reduce((sum, line) => sum + (Number(line.amount) || 0), 0);

                $box.html(
                    lines.map(line => `
                        <div class="d-flex justify-content-between gap-2 py-1 border-bottom border-light-subtle">
                            <span class="text-dark">${escape(line.label)}</span>
                            <span class="text-dark fw-semibold text-nowrap">${peso(line.amount)}</span>
                        </div>`).join('') +
                    `<div class="d-flex justify-content-between gap-2 pt-2">
                        <span class="fw-bold text-dark">Total customization</span>
                        <span class="fw-bold text-nowrap" style="color: #997404;">${peso(total)}</span>
                    </div>`
                );
            }

            /**
             * Open the Design Inspection popup on a tailored line: the model
             * rebuilt from its recipe, with the recipe and the charges floating
             * over the scene. The View modal's thumbnails open it and so do the
             * Review modal's — one popup and one 3D pipeline for both, stacked
             * above whichever modal asked.
             *
             * `design` is the line's custom design with product_name set by
             * the caller, which is what picks the model to build.
             */
            function openDesignInspection(design) {
                if (!design) return;

                $('#detailPopupImage').attr('src', design.snapshot || '').removeClass('d-none');
                $('#preview-loader').removeClass('d-none').html(
                    '<div class="spinner-border text-warning mb-2" role="status"></div>' +
                    '<div class="fw-bold text-uppercase opacity-75" style="font-size: 0.7rem; letter-spacing: 0.06em;">Initializing 3D Scene...</div>'
                );

                let recipe = design.recipe;
                if (typeof recipe === 'string') {
                    try { recipe = JSON.parse(recipe); } catch (e) { recipe = {}; }
                }
                recipe = recipe || {};
                $('#detailPopupRecipe').text(JSON.stringify(recipe, null, 4));
                renderDesignCharges(design.price_breakdown);

                const modal = new bootstrap.Modal(document.getElementById('designDetailPopup'));
                modal.show();

                setTimeout(() => {
                    try {
                        const container = document.getElementById('admin-three-container');
                        if (container.querySelector('canvas')) {
                            container.querySelector('canvas').remove();
                            if (typeof renderer !== 'undefined' && renderer) {
                                renderer.dispose();
                                renderer = null;
                            }
                        }

                        const itemName = (design.product_name || '').toLowerCase();
                        let baseShape = 't-shirt';
                        // Polo before any shirt match: a polo is its own model,
                        // and falling through would preview it as a t-shirt.
                        if (itemName.includes('polo')) baseShape = 'polo';
                        else if (itemName.includes('mug')) baseShape = 'mug';
                        else if (itemName.includes('umbrella')) baseShape = 'umbrella';
                        else if (itemName.includes('bag')) baseShape = 'bag';
                        else if (itemName.includes('shorts')) baseShape = 'shorts';
                        else if (recipe.base_style) baseShape = recipe.base_style;

                        // Merge, don't replace — a wholesale assignment here
                        // dropped the texture catalogue and every previewed
                        // design rendered blank white.
                        window.CustomizerConfig = Object.assign(window.CustomizerConfig || {}, {
                            initialShape: baseShape
                        });

                        init('admin-three-container');

                        setTimeout(() => {
                            loadDesignRecipePreview(recipe);
                            $('#preview-loader').addClass('d-none');
                            $('#detailPopupImage').addClass('d-none');
                        }, 800);
                    } catch (err) {
                        console.error('3D Preview failed to initialize:', err);
                        $('#preview-loader').html('<div class="text-danger small">3D engine failed to start. Showing snapshot instead.</div>');
                        $('#detailPopupImage').removeClass('d-none');
                    }
                }, 500);
            }

            // The View modal threads the design through its thumbnail's data attribute.
            $(document).on('click', '.btn-popout-design', function () {
                openDesignInspection($(this).data('design'));
            });

            // The popup opens over the View or Review modal, which Bootstrap
            // does not cater for: every backdrop gets the same z-index, so the
            // popup's would sit under the modal it is meant to dim, and that
            // modal's header and buttons would show through undimmed. Lift the
            // new backdrop above it — after this event, since Bootstrap appends
            // the backdrop once the event has fired.
            $('#designDetailPopup').on('show.bs.modal', function () {
                setTimeout(() => {
                    const backdrops = document.querySelectorAll('.modal-backdrop');
                    const top = backdrops[backdrops.length - 1];
                    if (top && backdrops.length > 1) top.style.zIndex = '1065';
                }, 0);
            });

            $('#designDetailPopup').on('hidden.bs.modal', function () {
                const container = document.getElementById('admin-three-container');
                if (container && container.querySelector('canvas')) {
                    container.querySelector('canvas').remove();
                }
                if (typeof renderer !== 'undefined' && renderer) {
                    renderer.dispose();
                    renderer = null;
                }

                // Bootstrap drops .modal-open from the body when any modal
                // closes, which would unlock page scrolling behind the modal
                // still open underneath.
                if (document.querySelector('.modal.show')) {
                    document.body.classList.add('modal-open');
                }
            });
        </script>
    @endpush
@endsection
