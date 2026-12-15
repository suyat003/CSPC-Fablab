{{-- The dark / light switch in the admin, staff and customer top bars
     (Sir Paguio's request, ICTU suggestions #10). It only flips the page's
     data-bs-theme; partials/dark-theme does the rest, and remembers the
     choice in this browser. --}}
<button type="button" class="navbar-action-btn theme-toggle" data-theme-toggle
    data-bs-toggle="tooltip" data-bs-placement="bottom" title="Dark mode" aria-label="Switch to dark mode">
    <i class="bi bi-moon-stars"></i>
</button>
