{{-- After the cart submits an order for approval (ICTU suggestions #11):
     FabLab sets the final price, and the customer checks out from My Orders
     after that. Built on the shop's Quick View theme (.qv-modal). --}}
<div class="modal fade qv-modal" id="approvalModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
    data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-4 p-lg-5 text-center">
                <span class="qv-icon qv-icon-success mb-4">
                    <i class="bi bi-clock-history"></i>
                </span>

                <span class="qv-eyebrow d-block mx-auto mb-3" style="width: fit-content;">Submitted for Approval</span>
                <h4 class="qv-title mb-3">Waiting for the Final Price</h4>

                <p class="text-muted small mb-4">
                    FabLab is reviewing your order and will set the final price. We will let you know when it is
                    set. Then open the order in <strong>My Orders</strong> and check out, paying at PAXS or through a
                    Purchase Request, or decline it.
                </p>

                <div class="qv-tile text-start mb-4">
                    <p class="mb-0 small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        You have <strong>{{ config('fablab.checkout_days') }} days</strong> to check out once the price
                        is set. Your items are held until then, and nothing is charged before you check out.
                    </p>
                </div>

                <div class="qv-actions">
                    <a href="{{ route('customer.orders.index') }}" class="btn btn-primary btn-lg shadow-sm">
                        Go to My Orders
                    </a>
                    <button type="button" class="btn btn-light py-2 small" data-bs-dismiss="modal"
                        onclick="location.reload()">
                        Close &amp; Continue Shopping
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
