{{-- The profile pop-ups' sign-in section, for every role. There is no
     password to set or change: everyone signs in with Google (see
     App\Http\Controllers\Auth\AuthController). Styled by the
     .profile-secured-* rules each profile pop-up carries. --}}
<h6 class="profile-section-title">
    <i class="bi bi-shield-lock me-2"></i>Sign-in
</h6>

<div class="profile-secured-card">
    <div class="d-flex align-items-center gap-3">
        <div class="profile-secured-icon">
            <i class="bi bi-google"></i>
        </div>
        <div class="flex-grow-1 text-break">
            <p class="fw-bold mb-1 text-dark">Signed in with Google</p>
            <p class="small mb-0 text-muted">
                You sign in with the Google account <strong>{{ auth()->user()->email }}</strong>.
                There is no password to set or change.
            </p>
        </div>
    </div>
</div>
