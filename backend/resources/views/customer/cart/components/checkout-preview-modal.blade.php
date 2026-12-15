<div class="modal fade" id="checkoutPreviewModal" tabindex="-1" aria-labelledby="checkoutPreviewModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 bg-transparent shadow-none">

            <!-- Receipt Container. modal-scroll-area: this modal has no
                 .modal-body, so the receipt itself is the scroll area — a long
                 order list scrolls on the receipt, not on the page. -->
            <div class="receipt-container modal-scroll-area mx-auto position-relative bg-white pt-4 px-4 pb-5 shadow-lg"
                style="width: 100%; max-width: 380px; clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); border-radius: 5px;">

                <!-- Receipt Header -->
                <div class="text-center mb-4">
                    <img src="{{ asset('img/FABLAB-LOGO.png') }}" alt="Logo" class="mb-2"
                        style="width: 60px; height: 60px; object-fit: contain; filter: grayscale(100%);">
                    <h5 class="fw-bold text-uppercase mb-0" style="letter-spacing: 2px;">CSPC FABLAB</h5>
                    <p class="text-muted small mb-0">Camarines Sur Polytechnic Colleges</p>
                    <div class="my-3 border-bottom border-dark border-2 border-dashed"></div>
                    <h6 class="fw-bold text-uppercase mb-0">Order Preview</h6>
                    <p class="text-muted small" id="receiptDate"></p>
                </div>

                <!-- Customer Info. Updates via is filled from the cart's
                     choice when the preview opens; how it is paid for and who
                     it is for are asked at checkout, after the final price. -->
                <div class="mb-3 small">
                    <div class="d-flex justify-content-between gap-3">
                        <span class="text-muted">Customer:</span>
                        <span class="fw-bold text-dark text-end">{{ auth()->user()->fullname }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-3">
                        <span class="text-muted text-nowrap">Updates via:</span>
                        <span class="fw-bold text-dark text-end" id="previewUpdates">Email</span>
                    </div>
                </div>

                <!-- Items Line -->
                <div class="border-top border-dark border-dashed my-2"></div>

                <!-- Items Table -->
                <div class="">
                    <table class="table table-borderless table-sm mb-0 small" id="previewTable">
                        <tbody id="previewItemsBody">
                            <!-- Items will be injected via JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                <div class="border-top border-dark border-dashed my-2"></div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-uppercase small">Estimated Total</span>
                    <span class="fw-bold fs-5" id="previewTotal"></span>
                </div>
                <p class="small mb-0 text-center" style="color: #7a5c00;">
                    <i class="bi bi-exclamation-circle-fill me-1"></i><strong>Estimate only.</strong>
                    FabLab sets the final price before you check out.
                </p>

                <div class="border-top border-dark border-dashed my-3"></div>

                {{-- This is a preview, not the slip. The order number and its
                     barcode only exist once the order is checked out, and they
                     arrive on the transaction slip — so no made-up reference is
                     shown here. --}}
                <div class="text-center mb-2">
                    <p class="small fw-bold mb-1">WHAT HAPPENS NEXT</p>
                    {{-- "by email and SMS" follows the boxes ticked on the cart. --}}
                    <p class="small text-muted mb-0">
                        FabLab reviews your order and sets the <strong>final price</strong>. You are told in the
                        bell<span data-preview-told-by></span>. Then check out from <strong>My Orders</strong> within
                        {{ config('fablab.checkout_days') }} days, paying at <strong>PAXS</strong> or through a
                        <strong>Purchase Request</strong>, or decline it. Nothing is charged before you check out.
                    </p>
                </div>

                <!-- Actions -->
                <div class="mt-4 d-grid gap-2">
                    <button type="button" class="btn btn-dark rounded-0 fw-bold py-2 text-uppercase"
                        id="confirmPlaceOrderBtn" style="letter-spacing: 1px;">
                        Submit for Approval
                    </button>
                    <button type="button"
                        class="btn btn-outline-secondary rounded-0 fw-bold py-2 text-uppercase small border-0"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>
                </div>

                <!-- Jagged Bottom Edge (CSS Trick) -->
                <div class="receipt-jagged-edge"></div>
            </div>

        </div>
    </div>
</div>

<style>
    .receipt-container {
        font-family: 'Courier New', Courier, monospace;
        position: relative;
    }

    .border-dashed {
        border-style: dashed !important;
    }

    /* Jagged edge effect */
    .receipt-jagged-edge {
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 100%;
        height: 20px;
        background: radial-gradient(circle, transparent 50%, #fff 50%) 0 0/20px 20px repeat-x;
        transform: rotate(180deg);
    }

    /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
    [data-bs-theme="dark"] .receipt-jagged-edge { background: radial-gradient(circle, transparent 50%, var(--fl-surface) 50%) 0 0/20px 20px repeat-x; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkoutModalEl = document.getElementById('checkoutPreviewModal');
        checkoutModalEl.addEventListener('show.bs.modal', function (event) {
            // Set dynamic date
            const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
            document.getElementById('receiptDate').innerText = new Date().toLocaleDateString('en-US', options);
        });
    });
</script>