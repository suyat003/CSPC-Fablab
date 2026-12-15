<div class="modal fade qv-modal profile-modal" id="profileModal" tabindex="-1" aria-labelledby="profileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            {{-- No header bar: the close floats over the rail, and the title
                 sits above the fields, the way the shop's Quick View does it. --}}
            <button type="button" class="qv-close" data-bs-dismiss="modal" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>

            <div class="modal-body p-0 bg-white">
                <form action="{{ route('customer.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-0">
                        <!-- Left: Photo & Identity -->
                        <div class="col-md-4 qv-rail profile-side-panel p-4 text-center d-flex flex-column justify-content-center">
                            <div class="mb-3 position-relative d-inline-block mx-auto">
                                <div class="profile-avatar-frame">
                                    <img src="{{ \App\Support\Avatar::for(auth()->user(), '0e2e45', 'ffc508', 'Customer') }}"
                                        alt="Profile Photo" class="w-100 h-100 rounded-circle object-fit-cover"
                                        id="customerProfilePreview">
                                </div>
                                <label for="customerProfilePhotoInput" class="profile-photo-edit">
                                    <i class="bi bi-camera-fill"></i>
                                </label>
                                <input type="file" name="photo" id="customerProfilePhotoInput" class="d-none"
                                    accept="image/*" onchange="previewImage(this, 'customerProfilePreview')">
                            </div>

                            <h5 class="fw-bold text-dark mb-1">{{ auth()->user()->fullname ?? 'Customer Name' }}</h5>
                            <span class="profile-role-badge mb-3">
                                <i class="bi bi-bag-heart me-1"></i>Customer
                            </span>
                            <p class="text-muted small mb-0 text-truncate">
                                <i class="bi bi-envelope me-1"></i>{{ auth()->user()->email ?? 'customer@example.com' }}
                            </p>
                        </div>

                        <!-- Right: Form Fields -->
                        <div class="col-md-8 p-4">
                            <div class="mb-4">
                                <span class="qv-eyebrow">Account</span>
                                <h3 class="qv-title h4 mb-0 mt-2" id="profileModalLabel">My Profile</h3>
                            </div>

                            <h6 class="profile-section-title">
                                <i class="bi bi-person-vcard me-2"></i>Personal Information
                            </h6>

                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <div class="form-floating profile-field">
                                        <input type="text" name="fullname" class="form-control"
                                            id="custName" placeholder="Full Name"
                                            value="{{ auth()->user()->fullname ?? '' }}" required>
                                        <label for="custName">Full Name</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating profile-field">
                                        <input type="text" name="address" class="form-control"
                                            id="custAddress" placeholder="Address"
                                            value="{{ auth()->user()->address ?? '' }}">
                                        <label for="custAddress">Address</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    {{-- Sign-in finds the account by its Google email, so it is
                                         shown but can't be changed (no name: never submitted). --}}
                                    <div class="form-floating profile-field">
                                        <input type="email" class="form-control"
                                            id="custEmail" placeholder="name@example.com"
                                            value="{{ auth()->user()->email ?? '' }}" disabled>
                                        <label for="custEmail">Email Address (Google)</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating profile-field">
                                        <input type="text" name="contact_number" class="form-control"
                                            id="custPhone" placeholder="Mobile Number"
                                            value="{{ auth()->user()->contact_number ?? '' }}">
                                        <label for="custPhone">Contact Number</label>
                                    </div>
                                    {{-- Whether the number has proven it gets texts. A new number is
                                         texted a code when saved (Customer\ProfileController). --}}
                                    <div class="small mt-1 d-flex flex-wrap align-items-center gap-2 phone-verify-status">
                                        @if (filled(auth()->user()->contact_number) && auth()->user()->phone_verified)
                                            <span class="text-success fw-semibold"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                                        @elseif (filled(auth()->user()->contact_number))
                                            <span class="fw-semibold" style="color: #997404;"><i class="bi bi-exclamation-circle me-1"></i>Not verified</span>
                                            <button type="submit" form="verifyPhoneForm" class="btn btn-link btn-sm p-0 fw-semibold">Verify now</button>
                                        @endif
                                        <span class="text-muted">Changing it texts a code to the new number.</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating profile-field">
                                        <select class="form-select" id="custGender" name="gender">
                                            <option value="" disabled {{ empty(auth()->user()->gender) ? 'selected' : '' }}>Select Gender</option>
                                            <option value="Male" {{ (auth()->user()->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                                            <option value="Female" {{ (auth()->user()->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                                            <option value="Other" {{ (auth()->user()->gender ?? '') == 'Other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        <label for="custGender">Gender</label>
                                    </div>
                                </div>
                            </div>

                            <h6 class="profile-section-title">
                                <i class="bi bi-mortarboard me-2"></i>Academic Info
                            </h6>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating profile-field">
                                        <input type="text" name="degree" class="form-control"
                                            id="custDegree" placeholder="Degree/Program"
                                            value="{{ auth()->user()->degree ?? '' }}">
                                        <label for="custDegree">Degree / Program</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-floating profile-field">
                                        <input type="text" name="year" class="form-control"
                                            id="custYear" placeholder="Year Level"
                                            value="{{ auth()->user()->year ?? '' }}">
                                        <label for="custYear">Year</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-floating profile-field">
                                        <input type="text" name="section" class="form-control"
                                            id="custSection" placeholder="Section"
                                            value="{{ auth()->user()->section ?? '' }}">
                                        <label for="custSection">Section</label>
                                    </div>
                                </div>
                            </div>

                            @include('shared.google-sign-in-card')
                        </div>
                    </div>

                    <div class="profile-modal-footer">
                        <div class="qv-actions qv-actions-row w-100">
                            <button type="button" class="btn btn-light py-2 small" data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-primary shadow-sm profile-btn-save">
                                <i class="bi bi-check2 me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- The "Verify now" button sits inside the profile form but posts here: it
     texts a code to the number on the account. --}}
<form id="verifyPhoneForm" action="{{ route('verify.code.resend') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="verification_mode" value="sms">
    <input type="hidden" name="target" value="current">
</form>

<style>
    /* The card, the close button and the eyebrow now come from the shared
       .qv-modal theme in layout/app.blade.php. What is left here is the
       parts of this modal that theme does not cover. */
    .profile-side-panel {
        background-color: #f8f9fa;
        border-right: 1px solid rgba(0, 0, 0, 0.05);
    }

    .profile-avatar-frame {
        width: 130px;
        height: 130px;
        padding: 4px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0e2e45, #ffc508);
        display: inline-block;
    }
    .profile-avatar-frame img {
        background-color: #fff;
        border: 3px solid #fff;
    }
    .profile-photo-edit {
        position: absolute;
        bottom: 4px; right: 4px;
        width: 36px; height: 36px;
        border-radius: 50%;
        background-color: #0e2e45;
        color: #ffc508;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 2px solid #fff;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }
    .profile-photo-edit:hover {
        background-color: #ffc508;
        color: #0e2e45;
    }

    .profile-role-badge {
        display: inline-block;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(255, 197, 8, 0.12);
        color: #b8860b;
        border: 1px solid rgba(255, 197, 8, 0.3);
    }

    .profile-section-title {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #6c757d;
        padding-bottom: 10px;
        margin-bottom: 14px;
        border-bottom: 1px solid rgba(0, 0, 0, 0.06);
    }

    .profile-field .form-control,
    .profile-field .form-select {
        background-color: #f8f9fa;
        border: 1px solid transparent;
        border-radius: 10px;
        transition: all 0.2s ease;
    }
    .profile-field .form-control:focus,
    .profile-field .form-select:focus {
        background-color: #fff;
        border-color: #ffc508;
        box-shadow: 0 0 0 3px rgba(255, 197, 8, 0.12);
    }
    .profile-field label { color: #6c757d; }

    .profile-btn-outline {
        background-color: transparent;
        border: 1.5px dashed rgba(14, 46, 69, 0.3);
        color: #0e2e45;
        border-radius: 12px;
        padding: 12px;
        transition: all 0.2s ease;
    }
    .profile-btn-outline:hover {
        background-color: rgba(255, 197, 8, 0.08);
        border-color: #ffc508;
        color: #0e2e45;
    }

    .profile-secured-card {
        padding: 14px 16px;
        border-radius: 12px;
        background-color: #f8f9fa;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }
    .profile-secured-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(25, 135, 84, 0.1);
        color: #198754;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .profile-link {
        color: #0e2e45;
        font-weight: 600;
        text-decoration: none;
        border-bottom: 1px dashed rgba(14, 46, 69, 0.4);
    }
    .profile-link:hover { color: #ffc508; border-bottom-color: #ffc508; }

    .profile-modal-footer {
        background-color: #fff;
        padding: 16px 24px;
        border-top: 1px solid rgba(0, 0, 0, 0.05);
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .profile-btn-save {
        transition: all 0.2s ease;
    }
    .profile-btn-save:hover {
        background-color: #ffc508;
        border-color: #ffc508;
        color: #0e2e45;
    }

    /* ── Mobile ( < lg / 992px ) — ResponsiveMobileNote.md §6 ──
       The two columns already stack via col-md-*; here we tighten
       spacing/type so the modal isn't cramped on a phone. */
    @media (max-width: 991.98px) {
        .profile-modal .modal-dialog { margin: 0.5rem; }
        .profile-modal .qv-title { font-size: 1.05rem; }
        .profile-modal-footer { padding: 12px 16px; }
        .profile-modal .profile-side-panel { padding: 1.25rem !important; }
        .profile-modal .col-md-8.p-4 { padding: 1.25rem !important; }
        .profile-modal .row.g-3 { --bs-gutter-y: 0.5rem; }
        .profile-modal .form-control,
        .profile-modal .profile-field label,
        .profile-modal .btn,
        .profile-modal small,
        .profile-modal .small { font-size: 0.85rem; }
        .profile-avatar-frame { width: 104px; height: 104px; }
    }
    @media (max-width: 575.98px) {
        .profile-modal-footer { flex-direction: column; }
        .profile-modal-footer .btn { width: 100%; }
    }

    /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
    [data-bs-theme="dark"] .profile-side-panel { background-color: var(--fl-surface-2); border-right: 1px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .profile-avatar-frame img { background-color: var(--fl-surface); border: 3px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .profile-photo-edit { border: 2px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .profile-section-title { color: var(--fl-text-muted); border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .profile-field .form-control, [data-bs-theme="dark"] .profile-field .form-select { background-color: var(--fl-surface-2); }
    [data-bs-theme="dark"] .profile-field .form-control:focus, [data-bs-theme="dark"] .profile-field .form-select:focus { background-color: var(--fl-surface); }
    [data-bs-theme="dark"] .profile-field label { color: var(--fl-text-muted); }
    [data-bs-theme="dark"] .profile-btn-outline { border: 1.5px dashed rgba(255, 255, 255, 0.1); color: #95c6e9; }
    [data-bs-theme="dark"] .profile-btn-outline:hover { color: #95c6e9; }
    [data-bs-theme="dark"] .profile-secured-card { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .profile-secured-icon { color: #93ebc2; }
    [data-bs-theme="dark"] .profile-link { color: #95c6e9; border-bottom: 1px dashed rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .profile-modal-footer { background-color: var(--fl-surface); border-top: 1px solid rgba(255, 255, 255, 0.1); }
</style>

<script>
    if (typeof previewImage !== 'function') {
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById(previewId).src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    }

    var profileModal = document.getElementById('profileModal');
    if (profileModal) {
        document.body.appendChild(profileModal);
    }
</script>
