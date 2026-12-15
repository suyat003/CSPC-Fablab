{{--
    The deliveries a purchase order came in (ICTU #6), oldest first: when,
    who received it, how much of each line at what unit price, and the note.
    A PO closed short says so, with why. The admin and staff PO pages share it.
--}}
@php
    $itemsById = $purchaseOrder->items->keyBy('purchase_order_item_id');
    $readable = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
@endphp
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-3 p-md-4">
        <h6 class="fw-bold text-dark text-uppercase small mb-3 d-flex align-items-center" style="letter-spacing: 0.04em;">
            <i class="bi bi-box-arrow-in-down me-2 text-primary"></i>Deliveries
            @if ($purchaseOrder->deliveries->isNotEmpty())
                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary ms-2">{{ $purchaseOrder->deliveries->count() }}</span>
            @endif
        </h6>

        @forelse ($purchaseOrder->deliveries as $delivery)
            <div class="po-delivery">
                <div class="d-flex justify-content-between align-items-baseline gap-2">
                    <div class="small fw-bold text-dark">{{ $delivery->created_at->format('M d, Y h:i A') }}</div>
                    <div class="text-muted text-end" style="font-size: 0.7rem;">
                        {{ $delivery->receiver->fullname ?? 'Former user' }}
                    </div>
                </div>
                <ul class="list-unstyled mb-0 mt-1">
                    @foreach ($delivery->items as $line)
                        @php $item = $itemsById[$line->purchase_order_item_id] ?? null; @endphp
                        <li class="d-flex justify-content-between gap-2 small">
                            <span class="text-dark text-truncate">{{ $item?->itemName() ?? 'Item deleted' }}</span>
                            <span class="text-muted text-nowrap">
                                {{ $readable($line->quantity) }} {{ $item?->unit() }} × ₱{{ number_format($line->unit_cost, 2) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
                @if ($delivery->note)
                    <div class="po-delivery-note"><i class="bi bi-chat-left-text me-1"></i>{{ $delivery->note }}</div>
                @endif
            </div>
        @empty
            <p class="text-muted small mb-0">
                @if ($purchaseOrder->status === 'delivered')
                    Delivered in full before deliveries were recorded.
                @else
                    Nothing has arrived yet.
                @endif
            </p>
        @endforelse

        @if ($purchaseOrder->wasClosedShort())
            <div class="po-delivery-closed">
                <i class="bi bi-flag-fill me-1"></i><span class="fw-semibold">Closed short:</span> the rest isn't coming.
                {{ $purchaseOrder->closed_note }}
            </div>
        @endif
    </div>
</div>
