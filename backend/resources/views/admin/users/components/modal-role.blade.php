{{-- Give an account another role (Admin\UserController::updateRole). The
     row's Role button fills in whose account it is. An admin's own row has no
     Role button: nobody changes their own role. --}}
<div class="modal fade user-form-modal" id="roleModal" tabindex="-1" aria-labelledby="roleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="user-form-modal-header">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="user-form-eyebrow">Admin</span>
                        <span class="user-form-eyebrow-divider">/</span>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="roleModalLabel">Change Role</h5>
                    </div>
                    <button type="button" class="user-form-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body p-0 bg-white">
                <form method="POST" action="" id="roleForm">
                    @csrf

                    <div class="p-4">
                        <p class="mb-1 fw-bold text-dark" id="roleUserName">—</p>
                        <p class="small text-muted mb-4 text-break" id="roleUserEmail">—</p>

                        <span class="form-label small fw-bold text-muted text-uppercase d-block mb-2">Role</span>
                        <div class="d-flex flex-column gap-2">
                            @foreach (['customer', 'staff', 'admin'] as $value)
                                <label class="user-role-option">
                                    <input type="radio" name="role" value="{{ $value }}" class="form-check-input mt-0" required>
                                    <span>
                                        <span class="fw-semibold d-block">{{ $roleBadges[$value]['label'] }}</span>
                                        <span class="small text-muted">{{ $roleHints[$value] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <p class="small text-muted mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>Takes effect on their next page. Their orders and history stay with the account.
                        </p>
                    </div>

                    <div class="user-form-modal-footer">
                        <button type="button" class="btn user-form-btn-cancel rounded-pill px-4" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn user-form-btn-save rounded-pill px-4">
                            <i class="bi bi-check2 me-1"></i>Save Role
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('roleModal');

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;

            document.getElementById('roleForm').action = button.getAttribute('data-route');
            document.getElementById('roleUserName').textContent = button.getAttribute('data-user-name');
            document.getElementById('roleUserEmail').textContent = button.getAttribute('data-user-email');

            const current = button.getAttribute('data-current-role');
            modal.querySelectorAll('input[name="role"]').forEach(function (radio) {
                radio.checked = radio.value === current;
            });
        });
    });
</script>
