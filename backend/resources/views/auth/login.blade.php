@extends('layout.app')

{{-- The one way in: Google. There is no sign-up form and no password
     (App\Http\Controllers\Auth\AuthController says why). A first sign-in
     makes a customer account; staff and admins use the same button. --}}

{{-- Sign-in errors (a disabled account, a Google failure) show in the card,
     where they stay, rather than as a toast that disappears. --}}
@section('flash-inline', '1')

@section('content')
    <div class="min-vh-100 d-flex align-items-center justify-content-center py-5 pt-auth-mobile" style="background-color: #05111a;">
        <!-- Background Decor -->
        <div class="position-absolute top-0 start-0 w-100 h-100 overflow-hidden" style="pointer-events: none;">
            <div class="position-absolute top-0 start-50 translate-middle bg-primary bg-opacity-20 rounded-circle blur-3xl opacity-50 auth-bg-blur"
                style="width: 600px; height: 600px; filter: blur(100px);"></div>
        </div>

        <!-- Logo Top Left -->
        <a href="{{ route('landing') }}" class="position-absolute top-0 start-0 m-3 m-md-4 z-3 auth-logo-link">
            <img src="{{ asset('FABLAB-LOGO.png') }}" alt="FABLAB" class="auth-logo">
        </a>

        <div class="container position-relative z-1 px-3 px-sm-4">
            <div class="auth-card mx-auto">

                <!-- Header -->
                <div class="text-center">
                    <span class="auth-emblem">
                        <img src="{{ asset('FABLAB-LOGO.png') }}" alt="" aria-hidden="true">
                    </span>
                    <h1 class="auth-title">Welcome to FAB<span class="text-gradient-gold">LAB</span></h1>
                    {{-- Customers need an account on the allowed domains
                         (AllowedEmailDomains), so say which. A guest sent here
                         from a customer page, such as Customize on the landing
                         page, is told they'll be taken back to it. --}}
                    @php
                        $domains = \App\Support\AllowedEmailDomains::restricted()
                            ? \App\Support\AllowedEmailDomains::describe(fn ($domain) => '<strong class="auth-domain">' . e($domain) . '</strong>') . ' '
                            : '';
                        $then = session()->has('url.intended') ? 'to carry on where you left off.' : 'to continue.';
                    @endphp
                    <p class="auth-lead">Sign in with your {!! $domains !!}Google account {{ $then }}</p>
                </div>

                @if (session('error'))
                    <div class="auth-alert" role="alert">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @foreach (['success', 'status'] as $flash)
                    @if (session($flash))
                        <div class="auth-alert is-info" role="status">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>{{ session($flash) }}</span>
                        </div>
                    @endif
                @endforeach

                <!-- Google Button -->
                <a href="{{ route('auth.google') }}" id="googleSignIn" class="auth-google">
                    <img src="{{ asset('img/google-g.svg') }}" alt="" width="22" height="22">
                    <span id="googleSignInText">Continue with Google</span>
                </a>

                <ul class="auth-facts list-unstyled">
                    <li><i class="bi bi-person-plus"></i><span>New here? The same button creates your account.</span></li>
                    <li><i class="bi bi-key"></i><span>FabLab never sees your Google password.</span></li>
                </ul>

                {{-- The privacy note ICTU asked for, like the one on CSPC's
                     profiling system: said before anything is collected. --}}
                <div class="privacy-note">
                    <i class="bi bi-shield-lock"></i>
                    <p class="mb-0">
                        By continuing, you agree that the CSPC FabLab collects and uses your name, email,
                        mobile number and orders to process your orders, as explained in our
                        <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>,
                        in line with the Data Privacy Act of 2012 (RA 10173).
                    </p>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Responsive logo */
        .auth-logo {
            height: 60px;
        }

        @media (max-width: 575.98px) {
            .auth-logo {
                height: 42px;
            }
            .auth-bg-blur {
                width: 360px !important;
                height: 360px !important;
            }
        }

        @media (max-width: 767.98px) {
            .pt-auth-mobile {
                padding-top: 5rem !important;
            }
        }

        /* ---- The card ---------------------------------------------------- */
        .auth-card {
            position: relative;
            max-width: 460px;
            padding: 2.5rem 2.25rem 2.25rem;
            border-radius: 24px;
            overflow: hidden;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.065) 0%, rgba(255, 255, 255, 0.03) 100%);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
        }

        /* A gold rule along the top edge. */
        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 12%;
            right: 12%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #ffc508, transparent);
        }

        .auth-emblem {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 76px;
            height: 76px;
            margin-bottom: 0.75rem;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 197, 8, 0.18) 0%, rgba(255, 197, 8, 0) 70%);
        }

        .auth-emblem img {
            width: 60px;
            height: 60px;
        }

        .auth-title {
            margin-bottom: 0.4rem;
            color: #fff;
            font-size: 1.6rem;
            font-weight: 700;
        }

        .auth-lead {
            margin-bottom: 1.75rem;
            color: rgba(255, 255, 255, 0.62);
            font-size: 0.92rem;
        }

        .auth-domain {
            color: #fff;
            font-weight: 600;
            white-space: nowrap;
        }

        .auth-alert {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            margin-bottom: 1.25rem;
            padding: 0.8rem 1rem;
            border-radius: 12px;
            background: rgba(220, 53, 69, 0.12);
            border: 1px solid rgba(255, 128, 140, 0.35);
            color: #ffb3bb;
            font-size: 0.875rem;
            text-align: left;
        }

        .auth-alert.is-info {
            background: rgba(255, 197, 8, 0.1);
            border-color: rgba(255, 197, 8, 0.3);
            color: #ffe08a;
        }

        .auth-alert .bi {
            line-height: 1.4;
        }

        /* Google's own button style: white, the G, dark label. */
        .auth-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            width: 100%;
            min-height: 54px;
            padding: 0.75rem 1.25rem;
            border-radius: 14px;
            background: #fff;
            color: #1f1f1f;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
            transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .auth-google:hover {
            color: #1f1f1f;
            background: #f4f6f8;
            transform: translateY(-1px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35);
        }

        .auth-google:focus-visible {
            outline: 3px solid #ffc508;
            outline-offset: 3px;
        }

        /* While Google opens (see the script below). */
        .auth-google.is-loading {
            cursor: progress;
            pointer-events: none;
            transform: none;
        }

        .auth-facts {
            display: grid;
            gap: 0.5rem;
            margin: 1.25rem 0 0;
            color: rgba(255, 255, 255, 0.62);
            font-size: 0.85rem;
        }

        .auth-facts li {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
        }

        .auth-facts .bi {
            color: #ffc508;
            line-height: 1.5;
        }

        .privacy-note {
            display: flex;
            gap: 0.7rem;
            margin-top: 1.5rem;
            padding: 0.9rem 1rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.035);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.55);
            font-size: 0.78rem;
            line-height: 1.55;
        }

        .privacy-note .bi {
            color: #ffc508;
            font-size: 1rem;
            line-height: 1.3;
        }

        .privacy-note a {
            color: #ffc508;
            font-weight: 600;
            text-decoration: none;
        }

        .privacy-note a:hover {
            text-decoration: underline;
        }

        /* ---- Phones ------------------------------------------------------ */
        @media (max-width: 575.98px) {
            .auth-card {
                padding: 1.75rem 1.25rem 1.5rem;
            }

            .auth-emblem {
                width: 64px;
                height: 64px;
                margin-bottom: 0.5rem;
            }

            .auth-emblem img {
                width: 50px;
                height: 50px;
            }

            .auth-title {
                font-size: 1.35rem;
            }

            .auth-lead {
                margin-bottom: 1.4rem;
                font-size: 0.85rem;
            }

            .auth-google {
                min-height: 50px;
                font-size: 0.95rem;
            }

            .privacy-note {
                margin-top: 1.25rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .auth-google,
            .auth-google:hover {
                transition: none;
                transform: none;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Google's page can take a moment to open. Show that the click
            // registered, so nobody clicks again and starts a second sign-in.
            const button = document.getElementById('googleSignIn');
            const label = document.getElementById('googleSignInText');

            if (button && label) {
                button.addEventListener('click', function () {
                    button.classList.add('is-loading');
                    button.setAttribute('aria-busy', 'true');
                    label.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Opening Google...';
                });

                // Coming back with the browser's Back button shows the page
                // from cache, still saying "Opening Google...". Reset it.
                window.addEventListener('pageshow', function (event) {
                    if (event.persisted) {
                        button.classList.remove('is-loading');
                        button.removeAttribute('aria-busy');
                        label.textContent = 'Continue with Google';
                    }
                });
            }
        });
    </script>
@endsection
