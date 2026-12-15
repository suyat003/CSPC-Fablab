{{-- Add a staff or admin account before its owner first signs in
     (Admin\UserController::store). There is no password: the account waits
     for a Google sign-in with this email. Customers are never added here;
     they make their own account by signing in. --}}
<div class="modal fade user-form-modal" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="user-form-modal-header">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="user-form-eyebrow">Admin</span>
                        <span class="user-form-eyebrow-divider">/</span>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="addUserModalLabel">Add a Staff or Admin</h5>
                    </div>
                    <button type="button" class="user-form-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body p-0 bg-white">
                <form action="{{ route('admin.users.store') }}" method="POST" id="addUserForm">
                    @csrf
                    <input type="hidden" name="_form" value="add-user">

                    <div class="p-4">
                        <p class="small text-muted mb-4">
                            <i class="bi bi-google me-1"></i>Everyone signs in with Google, so there is no password.
                            The first time they sign in with this email, they land in this account with its role.
                            Customers don't need adding: signing in makes their account.
                        </p>

                        <div class="mb-3">
                            <label for="addUserName" class="form-label small fw-bold text-muted text-uppercase">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="fullname" id="addUserName" class="form-control user-form-input"
                                value="{{ old('_form') === 'add-user' ? old('fullname') : '' }}"
                                maxlength="255" placeholder="e.g. Juan Dela Cruz" required>
                        </div>

                        <div class="mb-3">
                            <label for="addUserEmail" class="form-label small fw-bold text-muted text-uppercase">Email of their Google account <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="addUserEmail" class="form-control user-form-input"
                                value="{{ old('_form') === 'add-user' ? old('email') : '' }}"
                                maxlength="255" placeholder="name@gmail.com or name@cspc.edu.ph" required>
                        </div>

                        <div class="mb-0">
                            <span class="form-label small fw-bold text-muted text-uppercase d-block mb-2">Role <span class="text-danger">*</span></span>
                            <div class="d-flex flex-column gap-2">
                                @foreach (['staff', 'admin'] as $value)
                                    <label class="user-role-option">
                                        <input type="radio" name="role" value="{{ $value }}" class="form-check-input mt-0"
                                            {{ (old('_form') === 'add-user' ? old('role', 'staff') : 'staff') === $value ? 'checked' : '' }} required>
                                        <span>
                                            <span class="fw-semibold d-block">{{ $roleBadges[$value]['label'] }}</span>
                                            <span class="small text-muted">{{ $roleHints[$value] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="user-form-modal-footer">
                        <button type="button" class="btn user-form-btn-cancel rounded-pill px-4" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn user-form-btn-save rounded-pill px-4">
                            <i class="bi bi-person-plus me-1"></i>Add Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($errors->any() && old('_form') === 'add-user')
    {{-- The form came back with an error: open it again, as it was typed. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('addUserModal')).show();
        });
    </script>
@endif
