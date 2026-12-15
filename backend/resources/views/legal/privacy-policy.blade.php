@extends('layout.app')

{{-- The Privacy Policy, public at /privacy-policy. ICTU asked for a privacy
     note like the one on CSPC's profiling system. The sign-in page links here
     next to its Google button, and so does the landing page's footer.

     A browser that hasn't accepted the policy is sent here first, before the
     landing page or Google sign-in, and gets the Accept bar at the end
     ($askToAccept, PrivacyPolicyController).

     Keep it true to what the system does: if a feature starts collecting
     something new, or sends data to a new outside service, say so here and
     move the date (App\Support\PrivacyPolicy::UPDATED), which asks every
     browser to accept it again. The contact address is FABLAB_PRIVACY_EMAIL,
     else FABLAB_CONTACT_EMAIL, else MAIL_FROM_ADDRESS (config/fablab.php). --}}
@section('content')
    @php
        $updated = \App\Support\PrivacyPolicy::updatedOn();
        $contact = config('fablab.privacy_email') ?: config('fablab.contact_email') ?: config('mail.from.address');
    @endphp

    <div class="min-vh-100 py-5 privacy-page" style="background-color: #05111a;">
        <a href="{{ route('landing') }}" class="position-absolute top-0 start-0 m-3 m-md-4 z-3">
            <img src="{{ asset('FABLAB-LOGO.png') }}" alt="FABLAB" class="privacy-logo">
        </a>

        <div class="container px-3 px-sm-4 pt-5 pt-md-4">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-9 col-xl-8">
                    <article class="privacy-card rounded-4 shadow-lg p-4 p-md-5">
                        <header class="mb-4">
                            <span class="privacy-eyebrow">Data Privacy Act of 2012 (RA 10173)</span>
                            <h1 class="h2 fw-bold mt-2 mb-1">Privacy Policy</h1>
                            <p class="text-muted small mb-0">Last updated {{ $updated }}</p>
                        </header>

                        <p>
                            The CSPC FabLab, the Fabrication Laboratory of Camarines Sur Polytechnic Colleges, runs this
                            website to take orders for customized products and to keep track of its materials and stock.
                            This page explains what personal information the website collects, why, who sees it, and
                            what you can ask of us. We handle it in line with the Data Privacy Act of 2012 (Republic
                            Act No. 10173).
                        </p>

                        <h2>What we collect</h2>
                        <ul>
                            <li>
                                <strong>From your Google account</strong>, when you sign in: your name, email address and
                                profile photo. Signing in happens on Google's own page, so we never see your Google password.
                            </li>
                            <li>
                                <strong>What you give us</strong>: your mobile number, and, if you fill them in on your
                                profile, your address, degree or program, year, section and gender.
                            </li>
                            <li>
                                <strong>Your orders</strong>: the products, sizes and quantities, prices, the office an
                                order is for, Purchase Request numbers and procurement documents, the official receipt
                                number from PAXS, and the designs you make in the customizer, including images you upload.
                            </li>
                            <li>
                                <strong>Technical information</strong>: a cookie that keeps you signed in, and the IP
                                address and browser stored with your sign-in session.
                            </li>
                        </ul>

                        <h2>Why we use it</h2>
                        <ul>
                            <li>To sign you in and keep your account to yourself.</li>
                            <li>To review, price, make and hand over your orders, and to keep the FabLab's records of
                                sales, stock and purchases.</li>
                            <li>To send you updates about your orders, by email or text, in the ways you choose at
                                checkout, and to text you a code that confirms your mobile number.</li>
                        </ul>
                        <p>We do not sell your information, and we do not use it for advertising.</p>

                        <h2>Who sees it</h2>
                        <ul>
                            <li><strong>FabLab staff and administrators</strong>, to handle your orders. Customers see
                                only their own orders.</li>
                            <li><strong>The CSPC offices that handle payment</strong>: PAXS, where you pay against your
                                transaction slip, and Procurement, for orders bought on a Purchase Request.</li>
                            <li><strong>Services that do one job for us</strong>, and receive only what that job needs:
                                Google, to sign you in; our email provider, to deliver our emails; and UniSMS, to deliver
                                texts to your mobile number.</li>
                        </ul>

                        <h2>How long we keep it</h2>
                        <p>
                            We keep your account while you use it. Your orders stay part of the FabLab's sales and inventory
                            records for as long as CSPC requires those records to be kept. A code we text you expires after
                            10 minutes.
                        </p>

                        <h2>How we protect it</h2>
                        <p>
                            Everyone signs in with Google, and each account sees only what its role needs: a customer sees
                            their own orders, and only FabLab staff and administrators see anyone else's. Only the people
                            who run the server can reach the database.
                        </p>

                        <h2>Your rights</h2>
                        <p>Under the Data Privacy Act you have the right to:</p>
                        <ul>
                            <li>be told how your information is used, which is what this page is for;</li>
                            <li>see the information we hold about you, and get a copy of it;</li>
                            <li>have it corrected (most of it you can change yourself on your Profile);</li>
                            <li>object to its use, and have it removed or blocked, except what the FabLab must keep in its
                                records of orders already made;</li>
                            <li>be compensated for harm caused by its misuse; and</li>
                            <li>complain to the National Privacy Commission (<a href="https://privacy.gov.ph" target="_blank" rel="noopener">privacy.gov.ph</a>).</li>
                        </ul>

                        <h2>Contact us</h2>
                        <p class="mb-0">
                            To ask about your information or use any of these rights,
                            @if ($contact)
                                email <a href="mailto:{{ $contact }}">{{ $contact }}</a>, or visit the FabLab at CSPC.
                            @else
                                visit the FabLab at CSPC.
                            @endif
                            If this page changes, the new version will be posted here with a new date.
                        </p>

                        @if ($askToAccept)
                            {{-- Stays at the bottom of the screen while the
                                 policy scrolls, and settles at its end. --}}
                            <div class="privacy-accept">
                                <p class="mb-0">
                                    <strong>Before you continue</strong>
                                    Please read and accept this policy.
                                </p>
                                <form method="POST" action="{{ route('privacy.accept') }}" class="privacy-accept-form">
                                    @csrf
                                    <button type="submit" class="btn btn-accent rounded-pill fw-bold privacy-accept-btn">
                                        <i class="bi bi-check2-circle me-2"></i>Accept and continue
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>

                    <p class="text-center mt-4 mb-0">
                        <a href="{{ route('login') }}" class="text-white-50 small text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i>Back to sign in
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .privacy-logo { height: 60px; }

        /* Paper on the dark page, like the code-entry card: easy to read. */
        .privacy-card {
            background-color: #ffffff;
            color: #24323d;
            line-height: 1.65;
        }
        .privacy-card h1 { color: #0e2e45; }
        .privacy-card h2 {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0e2e45;
            margin-top: 1.75rem;
            margin-bottom: 0.6rem;
        }
        .privacy-card ul { padding-left: 1.2rem; }
        .privacy-card li { margin-bottom: 0.4rem; }
        .privacy-card a { color: #0e2e45; font-weight: 600; }
        .privacy-eyebrow {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #8a6d00;
            background: rgba(255, 197, 8, 0.15);
            border-radius: 999px;
            padding: 0.3rem 0.75rem;
        }

        /* The Accept bar: navy, so it stands apart from the text it floats over. */
        .privacy-accept {
            position: sticky;
            bottom: 1rem;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 1rem 1.5rem;
            margin-top: 2rem;
            padding: 1rem 1rem 1rem 1.25rem;
            border-radius: 16px;
            background-color: #0e2e45;
            box-shadow: 0 14px 34px rgba(5, 17, 26, 0.32);
            color: rgba(255, 255, 255, 0.72);
            font-size: 0.85rem;
            line-height: 1.5;
        }
        .privacy-accept strong {
            display: block;
            color: #fff;
            font-size: 0.95rem;
        }
        .privacy-accept-form {
            flex-shrink: 0;
            margin-left: auto;
        }
        /* Gold in every state. Bootstrap reads these for hover, focus and press,
           which btn-accent alone leaves blank. */
        .privacy-accept-btn {
            --bs-btn-padding-x: 1.4rem;
            --bs-btn-padding-y: 0.6rem;
            --bs-btn-color: #0e2e45;
            --bs-btn-bg: #ffc508;
            --bs-btn-border-color: #ffc508;
            --bs-btn-hover-color: #0e2e45;
            --bs-btn-hover-bg: #eebb07;
            --bs-btn-hover-border-color: #eebb07;
            --bs-btn-active-color: #0e2e45;
            --bs-btn-active-bg: #d9a906;
            --bs-btn-active-border-color: #d9a906;
            --bs-btn-focus-shadow-rgb: 255, 197, 8;
            white-space: nowrap;
        }

        @media (max-width: 575.98px) {
            .privacy-logo { height: 42px; }
            .privacy-page { padding-top: 4.5rem !important; }
            .privacy-card { font-size: 0.92rem; }

            .privacy-accept {
                flex-direction: column;
                align-items: stretch;
                gap: 0.7rem;
                bottom: 0.75rem;
                margin-top: 1.5rem;
                padding: 0.85rem;
                font-size: 0.8rem;
                text-align: center;
            }
            .privacy-accept-form { margin-left: 0; }
            .privacy-accept-btn { width: 100%; }
        }
    </style>
@endsection
