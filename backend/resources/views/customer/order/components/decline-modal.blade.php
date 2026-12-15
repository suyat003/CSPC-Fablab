{{-- Turn down the final price FabLab set (ICTU suggestions #11). Posts to
     Customer\OrderController::decline: the order is cancelled and what it
     held goes back. Filled from the button that opens it: data-url,
     data-order-number and data-total. --}}
<div class="modal fade qv-modal" id="declineOrderModal" tabindex="-1" aria-labelledby="declineOrderModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content">
            <div class="modal-body p-4 p-lg-5 text-center">
                <button type="button" class="qv-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>

                <span class="qv-icon qv-icon-danger mb-4">
                    <i class="bi bi-x-octagon-fill"></i>
                </span>

                <span class="qv-eyebrow d-block mx-auto mb-3" style="width: fit-content;">My Orders</span>
                <h5 id="declineOrderModalLabel" class="qv-title mb-2">Decline the Final Price?</h5>

                <div class="qv-tile mb-4">
                    <div class="qv-tile-label">Order</div>
                    <div class="qv-tile-value">
                        <span id="declineOrderNumber" class="font-monospace"></span>
                        &middot; <span id="declineOrderTotal"></span>
                    </div>
                </div>

                <p class="text-muted small mb-4">
                    The order is cancelled and its items go back on the shelf. Nothing is charged. To order it
                    later, add it to your cart again.
                </p>

                <div class="qv-actions">
                    <form id="declineOrderForm" method="POST" action="" class="m-0 d-grid">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-lg">
                            <i class="bi bi-x-lg me-2"></i>Decline Order
                        </button>
                    </form>
                    <button type="button" class="btn btn-light py-2 small" data-bs-dismiss="modal">
                        No, Keep It
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('declineOrderModal');
        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) {
                return;
            }

            document.getElementById('declineOrderForm').action = button.getAttribute('data-url');
            document.getElementById('declineOrderNumber').textContent = button.getAttribute('data-order-number');
            document.getElementById('declineOrderTotal').textContent = button.getAttribute('data-total');
        });
    });
</script>
