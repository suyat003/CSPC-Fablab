{{-- Check out an order whose final price FabLab has set (ICTU suggestions
     #11): how it is paid for, and who it is for. Posts to
     Customer\OrderController::checkout. These questions were on the cart
     before prices came first.

     Filled from the button that opens it: data-url, data-order-number,
     data-total and data-deadline. Built on the shop's Quick View theme
     (.qv-modal), like the other dialogs on this page. --}}
<div class="modal fade qv-modal" id="checkoutOrderModal" tabindex="-1" aria-labelledby="checkoutOrderModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content">
            <form method="POST" id="checkoutOrderForm" class="m-0">
                @csrf
                <div class="modal-body p-4 p-lg-5">
                    <button type="button" class="qv-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>

                    <div class="text-center">
                        <span class="qv-icon qv-icon-accent mb-4">
                            <i class="bi bi-bag-check-fill"></i>
                        </span>

                        <span class="qv-eyebrow d-block mx-auto mb-3" style="width: fit-content;">Final Price Set</span>
                        <h5 id="checkoutOrderModalLabel" class="qv-title mb-2">Check Out</h5>
                        <div class="small text-muted mb-4">
                            Order <span id="checkoutOrderNumber" class="fw-bold font-monospace text-dark"></span>
                            &middot; <span id="checkoutOrderTotal" class="fw-bold text-primary"></span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-uppercase text-muted">How are you paying?</label>

                        <div class="checkout-option mb-2">
                            <input class="form-check-input" type="radio" name="payment_method"
                                id="checkoutMethodCash" value="cash" checked>
                            <label class="form-check-label" for="checkoutMethodCash">
                                <span class="fw-semibold">PAXS</span>
                                <span class="d-block text-muted">Your transaction slip is ready right away. Pay over the counter against it.</span>
                            </label>
                        </div>

                        <div class="checkout-option">
                            <input class="form-check-input" type="radio" name="payment_method"
                                id="checkoutMethodPr" value="pr">
                            <label class="form-check-label" for="checkoutMethodPr">
                                <span class="fw-semibold">Purchase Request (PR)</span>
                                <span class="d-block text-muted">For an office buying through CSPC procurement. File the PR with
                                    {{ config('fablab.procurement_email') }}, then enter its number here within
                                    {{ config('fablab.pr_deadline_days') }} days.</span>
                            </label>
                        </div>
                    </div>

                    {{-- Who the order is for. A Purchase Request is filed by an
                         office, so choosing one selects Office and locks
                         Personal out (syncCheckoutFor below). --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-uppercase text-muted">Who is this order for?</label>

                        <div class="checkout-option mb-2">
                            <input class="form-check-input" type="radio" name="ordered_for"
                                id="checkoutForPersonal" value="personal" checked>
                            <label class="form-check-label" for="checkoutForPersonal">
                                <span class="fw-semibold">Personal</span>
                                <span class="d-block text-muted">You are buying this for yourself.</span>
                            </label>
                        </div>

                        <div class="checkout-option">
                            <input class="form-check-input" type="radio" name="ordered_for"
                                id="checkoutForOffice" value="office">
                            <label class="form-check-label" for="checkoutForOffice">
                                <span class="fw-semibold">Office</span>
                                <span class="d-block text-muted">For a CSPC office or department.</span>
                            </label>
                        </div>

                        <div class="mt-2 d-none" id="checkoutOfficeField">
                            <label for="checkoutOfficeInput" class="visually-hidden">Office name</label>
                            <input type="text" name="office" id="checkoutOfficeInput" class="form-control" maxlength="255"
                                list="checkoutOfficeSuggestions" autocomplete="off"
                                placeholder="e.g. Office of the Registrar">
                            <datalist id="checkoutOfficeSuggestions">
                                @foreach($pastOffices as $pastOffice)
                                    <option value="{{ $pastOffice }}"></option>
                                @endforeach
                            </datalist>
                            <div class="invalid-feedback">Enter which office this order is for.</div>
                        </div>
                    </div>

                    <p class="small text-muted mb-4">
                        <i class="bi bi-clock-history me-1"></i>Check out by <strong id="checkoutOrderDeadline"></strong>.
                        Your items are held until then.
                    </p>

                    <div class="qv-actions">
                        <button type="submit" class="btn btn-primary btn-lg" id="checkoutOrderSubmit">
                            <i class="bi bi-bag-check me-2"></i>Check Out
                        </button>
                        <button type="button" class="btn btn-light py-2 small" data-bs-dismiss="modal">Not Now</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    #checkoutOrderModal .checkout-option {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 12px 14px;
        border: 1px solid #e3e7ec;
        border-radius: 12px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    #checkoutOrderModal .checkout-option:hover { background-color: #f8f9fa; }
    #checkoutOrderModal .checkout-option:has(input:checked) {
        border-color: #ffc508;
        background-color: rgba(255, 197, 8, 0.08);
    }
    #checkoutOrderModal .checkout-option .form-check-input { margin-top: 0.15rem; flex-shrink: 0; }
    #checkoutOrderModal .checkout-option .form-check-label { cursor: pointer; font-size: 0.875rem; }
    #checkoutOrderModal .checkout-option .form-check-label .text-muted { font-size: 0.78rem; line-height: 1.3; }
    #checkoutOrderModal .checkout-option:has(input:disabled) { opacity: 0.5; cursor: not-allowed; }
    #checkoutOrderModal .checkout-option:has(input:disabled) .form-check-label { cursor: not-allowed; }

    /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
    [data-bs-theme="dark"] #checkoutOrderModal .checkout-option { border: 1px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] #checkoutOrderModal .checkout-option:hover { background-color: var(--fl-surface-2); }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('checkoutOrderModal');
        if (!modal) {
            return;
        }

        const form = document.getElementById('checkoutOrderForm');
        const officeField = document.getElementById('checkoutOfficeField');
        const officeInput = document.getElementById('checkoutOfficeInput');
        const forOffice = document.getElementById('checkoutForOffice');
        const forPersonal = document.getElementById('checkoutForPersonal');

        const isPr = () => form.querySelector('input[name="payment_method"]:checked')?.value === 'pr';

        // A Purchase Request is always an office's, so choosing it selects
        // Office and takes Personal off the table until PAXS is back.
        function syncCheckoutFor() {
            if (isPr()) {
                forOffice.checked = true;
            }
            forPersonal.disabled = isPr();
            officeField.classList.toggle('d-none', !forOffice.checked);
            officeInput.classList.remove('is-invalid');
        }

        form.querySelectorAll('input[name="payment_method"], input[name="ordered_for"]').forEach(function (input) {
            input.addEventListener('change', function () {
                syncCheckoutFor();
                if (forOffice.checked && !officeInput.value.trim()) {
                    officeInput.focus();
                }
            });
        });

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) {
                return;
            }

            form.action = button.getAttribute('data-url');
            document.getElementById('checkoutOrderNumber').textContent = button.getAttribute('data-order-number');
            document.getElementById('checkoutOrderTotal').textContent = button.getAttribute('data-total');
            document.getElementById('checkoutOrderDeadline').textContent = button.getAttribute('data-deadline');

            const submit = document.getElementById('checkoutOrderSubmit');
            submit.disabled = false;
            submit.innerHTML = '<i class="bi bi-bag-check me-2"></i>Check Out';
            syncCheckoutFor();
        });

        // Asked here as well as on the server, so the customer isn't sent
        // round a page load to be told the office is missing.
        form.addEventListener('submit', function (event) {
            if (forOffice.checked && !officeInput.value.trim()) {
                event.preventDefault();
                officeInput.classList.add('is-invalid');
                officeInput.focus();
                return;
            }

            const submit = document.getElementById('checkoutOrderSubmit');
            submit.disabled = true;
            submit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Checking out...';
        });
    });
</script>
