{{--
    Close a partially delivered purchase order with what arrived (ICTU #6),
    when the rest isn't coming. It becomes Delivered, and its total what the
    deliveries cost. The admin and staff PO pages share it; $role picks the
    route.
--}}
@php
    $received = $purchaseOrder->receivedQuantities();
    $readable = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $short = $purchaseOrder->items->filter(fn ($item) => $purchaseOrder->remainingOf($item) > 0);
    $arrivedValue = $purchaseOrder->deliveries->sum(fn ($delivery) => $delivery->value());
@endphp
<div class="modal fade po-flow-modal" id="closePOModal" tabindex="-1" aria-labelledby="closePOModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <form class="modal-content border-0 shadow-lg overflow-hidden" method="POST"
            action="{{ route($role . '.purchase.close', $purchaseOrder->purchase_order_id) }}">
            @csrf
            <div class="po-flow-modal-header">
                <div class="po-flow-modal-icon is-close"><i class="bi bi-flag-fill"></i></div>
                <h5 class="modal-title fw-bold mb-1 text-white" id="closePOModalLabel">Close with What Arrived</h5>
                <p class="text-white-50 small mb-0">For when the rest isn't coming</p>
            </div>

            <div class="modal-body p-4">
                <p class="text-dark small mb-2">
                    <span class="fw-bold font-monospace">{{ $purchaseOrder->po_number }}</span> becomes
                    <span class="fw-bold">Delivered</span>, and its total what arrived:
                    <span class="fw-bold">₱{{ number_format($arrivedValue, 2) }}</span>. No longer expected:
                </p>
                <ul class="small mb-3 ps-3">
                    @foreach ($short as $item)
                        <li>
                            {{ $item->itemName() }}:
                            <span class="po-receive-short fw-semibold">{{ $readable($purchaseOrder->remainingOf($item)) }} {{ $item->unit() }}</span>
                            <span class="text-muted">of {{ $readable($item->quantity) }}</span>
                        </li>
                    @endforeach
                </ul>

                <label for="closeNote" class="form-label small fw-semibold text-dark">
                    Why <span class="text-muted fw-normal">(optional)</span>
                </label>
                <textarea id="closeNote" name="note" class="form-control" rows="2" maxlength="1000"
                    placeholder="For example: the supplier ran out."></textarea>
            </div>

            <div class="po-flow-modal-footer">
                <button type="button" class="btn fw-semibold rounded-pill px-4 po-flow-keep-btn" data-bs-dismiss="modal">
                    Keep Waiting
                </button>
                <button type="submit" class="btn fw-semibold rounded-pill px-4 po-flow-confirm-btn is-close">
                    <i class="bi bi-flag me-2"></i>Close Order
                </button>
            </div>
        </form>
    </div>
</div>
