{{--
    Dark mode for the admin, staff and customer pages (Sir Paguio's request,
    ICTU suggestions #10).

    How it works:
    - The switch (partials/theme-toggle, in each role's top bar) sets
      data-bs-theme="dark" on <html> and keeps the choice in localStorage.
      layout.app applies a saved choice in <head>, before anything paints,
      so a dark page never flashes white. Light stays the default.
    - Only pages layout.app marks data-themeable get it: the role pages. The
      landing, sign-in and privacy pages are designed dark already.
    - Bootstrap 5.3 darkens its own components from data-bs-theme. The rules
      below cover what Bootstrap doesn't: utility classes that stay light on
      purpose (bg-white, bg-light, text-dark, btn-light), the app's navy
      text-primary, the light page backgrounds the role pages set inline, and
      the inks and pale tints pages write in style="".
    - Colours a page sets in its own <style> block have dark twins at the end
      of that block ("Dark mode (partials/dark-theme): the rules above ...").
      A new light rule needs its twin, in the same palette: white and grey
      panels take --fl-surface / -2 / -3, a pale tint becomes a dark tint of
      its hue, dark text a light shade of its hue, light borders
      rgba(255, 255, 255, 0.1). Text on gold keeps its navy.
    - Printing switches back to light, so nothing prints light-on-white.
--}}
<style>
    [data-bs-theme="dark"] {
        color-scheme: dark;

        /* The palette, darkest first. The page sits a step above the
           sidebar's #05111a, so the sidebar still reads as its own panel. */
        --fl-page: #0b1620;
        --fl-surface: #132230;
        --fl-surface-2: #1a2c3c;
        --fl-surface-3: #22374a;
        --fl-border: rgba(255, 255, 255, 0.1);
        --fl-text: #e3e9ef;
        --fl-text-muted: #9aabbb;
        /* The app's navy #0e2e45 as text, lifted so it reads on dark. */
        --fl-primary-text: #8cc4ef;

        --bs-body-bg: var(--fl-page);
        --bs-body-bg-rgb: 11, 22, 32;
        --bs-body-color: var(--fl-text);
        --bs-body-color-rgb: 227, 233, 239;
        --bs-emphasis-color: #fff;
        --bs-secondary-color: var(--fl-text-muted);
        --bs-secondary-bg: var(--fl-surface-2);
        --bs-tertiary-bg: var(--fl-surface-2);
        --bs-border-color: var(--fl-border);
        --bs-border-color-translucent: var(--fl-border);
    }

    [data-bs-theme="dark"] body {
        background-color: var(--fl-page);
    }

    /* The role pages paint their shells light inline: #f8f9fa around the
       page, #f1f4f8 behind the content. */
    [data-bs-theme="dark"] [style*="background-color: #f8f9fa"],
    [data-bs-theme="dark"] [style*="background-color: #f1f4f8"],
    [data-bs-theme="dark"] [style*="background: #f8f9fa"],
    [data-bs-theme="dark"] [style*="background-color: #f4f6f8"] {
        background-color: var(--fl-page) !important;
    }

    [data-bs-theme="dark"] [style*="background-color: #ffffff"],
    [data-bs-theme="dark"] [style*="background-color:#ffffff"],
    [data-bs-theme="dark"] [style*="background: white"] {
        background-color: var(--fl-surface) !important;
    }

    /* Surfaces */
    [data-bs-theme="dark"] .bg-white {
        background-color: var(--fl-surface) !important;
    }

    [data-bs-theme="dark"] .bg-light {
        background-color: var(--fl-surface-2) !important;
    }

    [data-bs-theme="dark"] .card {
        --bs-card-bg: var(--fl-surface);
        --bs-card-cap-bg: var(--fl-surface-2);
    }

    [data-bs-theme="dark"] .modal {
        --bs-modal-bg: var(--fl-surface);
    }

    [data-bs-theme="dark"] .list-group {
        --bs-list-group-bg: var(--fl-surface);
    }

    [data-bs-theme="dark"] .dropdown-menu {
        --bs-dropdown-bg: var(--fl-surface-2);
    }

    /* Rows take the colour of the card they sit in. */
    [data-bs-theme="dark"] .table {
        --bs-table-bg: transparent;
        --bs-table-color: var(--fl-text);
    }

    /* Text. text-dark and text-primary stay dark on the gold and yellow
       backgrounds they are also used on (badges, accent buttons), unless
       that background is only a faint tint. */
    [data-bs-theme="dark"] .text-dark:not(.bg-warning, .bg-info, .bg-accent, .btn-warning, .btn-accent, .btn-info),
    [data-bs-theme="dark"] .text-dark[class*="bg-opacity-"],
    [data-bs-theme="dark"] .text-black {
        color: var(--fl-text) !important;
    }

    [data-bs-theme="dark"] .text-primary:not(.bg-warning, .bg-info, .bg-accent, .btn-warning, .btn-accent, .btn-info),
    [data-bs-theme="dark"] .text-primary[class*="bg-opacity-"] {
        color: var(--fl-primary-text) !important;
    }

    [data-bs-theme="dark"] :is(.bg-warning, .bg-info, .bg-accent, .btn-warning, .btn-accent, .btn-info):not([class*="bg-opacity-"]) .text-dark {
        color: #212529 !important;
    }

    [data-bs-theme="dark"] :is(.bg-warning, .bg-info, .bg-accent, .btn-warning, .btn-accent, .btn-info):not([class*="bg-opacity-"]) .text-primary {
        color: #0e2e45 !important;
    }

    /* Buttons */
    [data-bs-theme="dark"] .btn-light,
    [data-bs-theme="dark"] .btn-white {
        --bs-btn-bg: var(--fl-surface-2);
        --bs-btn-color: var(--fl-text);
        --bs-btn-border-color: var(--fl-border);
        --bs-btn-hover-bg: var(--fl-surface-3);
        --bs-btn-hover-color: #fff;
        --bs-btn-hover-border-color: var(--fl-border);
        --bs-btn-active-bg: var(--fl-surface-3);
        --bs-btn-active-color: #fff;
        background-color: var(--bs-btn-bg);
        color: var(--bs-btn-color);
        border-color: var(--bs-btn-border-color);
    }

    [data-bs-theme="dark"] .btn-light:hover,
    [data-bs-theme="dark"] .btn-white:hover {
        background-color: var(--fl-surface-3);
        color: #fff;
    }

    /* Navy buttons are lifted a step, or they vanish into the page. */
    [data-bs-theme="dark"] .btn-primary {
        background-color: #1d4f75;
        border-color: #1d4f75;
    }

    [data-bs-theme="dark"] .btn-primary:hover,
    [data-bs-theme="dark"] .btn-primary:focus,
    [data-bs-theme="dark"] .btn-primary:active {
        background-color: #24618f;
        border-color: #24618f;
    }

    [data-bs-theme="dark"] .btn-outline-dark {
        --bs-btn-color: var(--fl-text);
        --bs-btn-border-color: var(--fl-border);
        --bs-btn-hover-bg: var(--fl-surface-3);
        --bs-btn-hover-color: #fff;
    }

    [data-bs-theme="dark"] .btn-outline-primary {
        --bs-btn-color: var(--fl-primary-text);
        --bs-btn-border-color: var(--fl-primary-text);
        --bs-btn-hover-bg: #1d4f75;
        --bs-btn-hover-border-color: #1d4f75;
        --bs-btn-hover-color: #fff;
        color: var(--fl-primary-text);
        border-color: var(--fl-primary-text);
    }

    /* Inks the pages write inline (style="...; color: #0e2e45"), on status
       pills, role labels, badges and the like. Each was picked for a light
       page; on a dark one it takes a light shade of the same hue (worked out
       the way the pages' own dark rules were). Only a text colour matches:
       "background-color: #0e2e45" contains no "; color:" or leading "color:". */
    @php
        $inks = [
            '#0e2e45' => 'var(--fl-primary-text)',
            '#212529' => 'var(--fl-text)', '#333333' => 'var(--fl-text)', '#41464b' => 'var(--fl-text)',
            '#495057' => 'var(--fl-text-muted)', '#6c757d' => 'var(--fl-text-muted)',
            '#5a6268' => 'var(--fl-text-muted)', '#5c636a' => 'var(--fl-text-muted)',
            '#997404' => '#f9dc86', '#7a5c00' => '#f9dc86', '#7a5b00' => '#f9dc86',
            '#6c5200' => '#f9dc86', '#5c4a03' => '#f9dc86', '#664d03' => '#f9dc86',
            '#198754' => '#93ebc2', '#0c6c3a' => '#8cf2bd', '#0f8a6a' => '#8cf2d8', '#0f5132' => '#93ebc2',
            '#0d6efd' => '#86b4f9', '#0a58ca' => '#86b4f9', '#087990' => '#86e5f8', '#055160' => '#86e5f8',
            '#dc3545' => '#ec929b', '#a02633' => '#e798a0', '#842029' => '#e798a0', '#58151c' => '#e798a0',
            '#b95900' => '#f9bd86', '#6f42c1' => '#b69fe0',
        ];
    @endphp
    @foreach ($inks as $ink => $lifted)
        [data-bs-theme="dark"] :is([style^="color: {{ $ink }}" i], [style^="color:{{ $ink }}" i], [style*="; color: {{ $ink }}" i], [style*=";color: {{ $ink }}" i], [style*="; color:{{ $ink }}" i], [style*=";color:{{ $ink }}" i]) { color: {{ $lifted }} !important; }
    @endforeach

    /* The pale backgrounds those inks sit on inline (status badges like the
       equipment's Serviceable / Non-Serviceable), as a dark tint of the same
       hue, so the lifted ink above reads on them. */
    @php
        $tints = [
            '#fff8e1' => '#372f15', '#fff3cd' => '#372f15', '#d1f3df' => '#153723', '#fbe1e3' => '#371518',
            '#f7f9fb' => 'var(--fl-surface-2)', '#f2f4f7' => 'var(--fl-surface-2)', '#fdf3f4' => 'var(--fl-surface-2)',
            '#e9ecef' => 'var(--fl-surface-3)',
        ];
    @endphp
    @foreach ($tints as $tint => $dark)
        [data-bs-theme="dark"] :is([style*="background-color: {{ $tint }}" i], [style*="background-color:{{ $tint }}" i], [style*="background: {{ $tint }}" i], [style*="background:{{ $tint }}" i]) { background-color: {{ $dark }} !important; }
    @endforeach

    /* Charts (ApexCharts) draw their labels, grid and tooltips for a light
       page. The SVG sets fill as an attribute, which CSS outranks. */
    [data-bs-theme="dark"] .apexcharts-text tspan,
    [data-bs-theme="dark"] .apexcharts-title-text,
    [data-bs-theme="dark"] .apexcharts-subtitle-text {
        fill: var(--fl-text-muted) !important;
    }

    [data-bs-theme="dark"] .apexcharts-datalabel-label,
    [data-bs-theme="dark"] .apexcharts-datalabel-value {
        fill: var(--fl-text) !important;
    }

    [data-bs-theme="dark"] .apexcharts-legend-text {
        color: var(--fl-text) !important;
    }

    [data-bs-theme="dark"] .apexcharts-gridline,
    [data-bs-theme="dark"] .apexcharts-xaxis line,
    [data-bs-theme="dark"] .apexcharts-yaxis line,
    [data-bs-theme="dark"] .apexcharts-xaxis-tick {
        stroke: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .apexcharts-tooltip.apexcharts-theme-light,
    [data-bs-theme="dark"] .apexcharts-xaxistooltip,
    [data-bs-theme="dark"] .apexcharts-menu {
        background: var(--fl-surface-2) !important;
        border-color: var(--fl-border) !important;
        color: var(--fl-text) !important;
    }

    [data-bs-theme="dark"] .apexcharts-tooltip.apexcharts-theme-light .apexcharts-tooltip-title {
        background: var(--fl-surface-3) !important;
        border-color: var(--fl-border) !important;
    }

    [data-bs-theme="dark"] .apexcharts-menu-item:hover {
        background: var(--fl-surface-3) !important;
    }

    /* The switch: a sun on a dark page, a moon on a light one. */
    .theme-toggle .bi {
        transition: transform 0.3s ease;
    }

    .theme-toggle:hover .bi {
        transform: rotate(-20deg);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const html = document.documentElement;
        const isDark = () => html.getAttribute('data-bs-theme') === 'dark';

        // Show what a click will do, on every switch on the page.
        function sync() {
            const label = isDark() ? 'Light mode' : 'Dark mode';

            document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                button.querySelector('.bi').className = isDark() ? 'bi bi-sun' : 'bi bi-moon-stars';
                button.setAttribute('aria-label', 'Switch to ' + label.toLowerCase());
                button.setAttribute('aria-pressed', isDark() ? 'true' : 'false');

                const tip = window.bootstrap && bootstrap.Tooltip.getInstance(button);
                if (tip) {
                    tip.setContent({ '.tooltip-inner': label });
                } else {
                    button.setAttribute('title', label);
                }
            });
        }

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const dark = !isDark();

                if (dark) {
                    html.setAttribute('data-bs-theme', 'dark');
                } else {
                    html.removeAttribute('data-bs-theme');
                }

                try {
                    localStorage.setItem('fablab-theme', dark ? 'dark' : 'light');
                } catch (e) {
                    // Private browsing: the switch still works for this page.
                }

                sync();
            });
        });

        sync();

        // Print in light, whatever the screen shows.
        window.addEventListener('beforeprint', function () {
            if (isDark()) {
                html.dataset.printedFromDark = '1';
                html.removeAttribute('data-bs-theme');
            }
        });

        window.addEventListener('afterprint', function () {
            if (html.dataset.printedFromDark) {
                delete html.dataset.printedFromDark;
                html.setAttribute('data-bs-theme', 'dark');
            }
        });
    });
</script>
