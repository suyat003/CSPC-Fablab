{{--
    Receive Delivery (ICTU #6): how much of each line arrived, at what unit
    price, and a note. The admin and staff PO pages share it; $role picks the
    route. PurchaseOrderReceiving does the work: the stock goes up, the price
    paid becomes the item's current cost, and the PO is Partially Delivered
    until every line is in.

    Each line starts at what is still to come, so a full delivery is one
    click; a short one is the lines lowered.
--}}
@php
    $received = $purchaseOrder->receivedQuantities();
    // 39.50 → "39.5", 6.00 → "6": for inputs, then for reading.
    $plain = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $readable = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $toCome = $purchaseOrder->items->filter(fn ($item) => $purchaseOrder->remainingOf($item) > 0);
    $lineErrors = collect($errors->keys())->contains(fn ($key) => $key === 'lines' || str_starts_with($key, 'lines.'));
@endphp
<div class="modal fade po-flow-modal" id="receiveDeliveryModal" tabindex="-1" aria-labelledby="receiveDeliveryModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content border-0 shadow-lg overflow-hidden" method="POST"
            action="{{ route($role . '.purchase.receive', $purchaseOrder->purchase_order_id) }}">
            @csrf
            <div class="po-flow-modal-header">
                <div class="po-flow-modal-icon is-receive"><i class="bi bi-box-arrow-in-down"></i></div>
                <h5 class="modal-title fw-bold mb-1 text-white" id="receiveDeliveryModalLabel">Receive Delivery</h5>
                <p class="text-white-50 small mb-0">
                    <span class="font-monospace">{{ $purchaseOrder->po_number }}</span>
                    · {{ $purchaseOrder->supplier->name ?? 'Supplier' }}
                </p>
            </div>

            <div class="modal-body p-3 p-md-4">
                <p class="text-muted small mb-3">
                    Enter how much of each item arrived; leave a line at 0 if none of it came. The unit price is what
                    the supplier charged this time, and it becomes the item's current cost.
                </p>

                @error('lines')
                    <div class="alert alert-danger py-2 small">{{ $message }}</div>
                @enderror

                <div class="d-flex flex-column gap-2">
                    @foreach ($toCome as $item)
                        @php
                            $id = $item->purchase_order_item_id;
                            $remaining = $purchaseOrder->remainingOf($item);
                            $unit = $item->unit();
                        @endphp
                        <div class="po-receive-line">
                            <div class="po-receive-item">
                                <div class="fw-bold text-dark small text-truncate" title="{{ $item->itemName() }}">
                                    {{ $item->itemName() }}
                                    @if ($item->productVariant && $item->productVariant->label !== '')
                                        <span class="badge bg-light text-dark border rounded-pill fw-semibold ms-1"
                                            style="font-size: 0.65rem;">{{ $item->productVariant->label }}</span>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Ordered {{ $readable($item->quantity) }} {{ $unit }}
                                    @if (($received[$id] ?? 0) > 0)
                                        · {{ $readable($received[$id]) }} in
                                    @endif
                                    · <span class="fw-semibold po-receive-short">{{ $readable($remaining) }} to come</span>
                                </div>
                            </div>

                            <div class="po-receive-inputs">
                                <div>
                                    <label class="form-label text-muted mb-1" for="receiveQty{{ $id }}"
                                        style="font-size: 0.72rem;">Arrived now</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" id="receiveQty{{ $id }}" name="lines[{{ $id }}][quantity]"
                                            class="form-control @error("lines.$id.quantity") is-invalid @enderror"
                                            value="{{ old("lines.$id.quantity", $plain($remaining)) }}"
                                            min="0" max="{{ $plain($remaining) }}" step="{{ $item->countsWhole() ? 1 : 0.01 }}">
                                        @if ($unit)
                                            <span class="input-group-text">{{ $unit }}</span>
                                        @endif
                                    </div>
                                    @error("lines.$id.quantity")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div>
                                    <label class="form-label text-muted mb-1" for="receiveCost{{ $id }}"
                                        style="font-size: 0.72rem;">Unit price</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">₱</span>
                                        <input type="number" id="receiveCost{{ $id }}" name="lines[{{ $id }}][unit_cost]"
                                            class="form-control @error("lines.$id.unit_cost") is-invalid @enderror"
                                            value="{{ old("lines.$id.unit_cost", number_format((float) $item->cost, 2, '.', '')) }}"
                                            min="0" step="0.01">
                                    </div>
                                    @error("lines.$id.unit_cost")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3">
                    <label for="receiveNote" class="form-label small fw-semibold text-dark">
                        Note <span class="text-muted fw-normal">(optional)</span>
                    </label>
                    <textarea id="receiveNote" name="note" class="form-control @error('note') is-invalid @enderror"
                        rows="2" maxlength="1000"
                        placeholder="For example: 3 rolls short, the rest next week.">{{ $lineErrors ? old('note') : '' }}</textarea>
                    @error('note')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="po-flow-modal-footer">
                <button type="button" class="btn fw-semibold rounded-pill px-4 po-flow-keep-btn" data-bs-dismiss="modal">
                    Not Now
                </button>
                <button type="submit" class="btn fw-semibold rounded-pill px-4 po-flow-confirm-btn is-receive">
                    <i class="bi bi-box-arrow-in-down me-2"></i>Receive Delivery
                </button>
            </div>
        </form>
    </div>
</div>

@if ($lineErrors)
    {{-- The form came back with something to fix: open it again on it. --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('receiveDeliveryModal')).show();
        });
    </script>
@endif
