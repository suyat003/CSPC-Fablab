{{--
    Contact: how to reach the FabLab.

    This was the website template's: a made-up address, emails and phone
    number, and a message form that sent nothing. It now shows only real
    details: the FabLab at CSPC, plus whichever of FABLAB_CONTACT_EMAIL,
    FABLAB_CONTACT_PHONE, FABLAB_OFFICE_HOURS and FABLAB_FACEBOOK_URL are set
    (config/fablab.php, read in LandingController as $contact). A blank one
    is left out rather than shown wrong.
--}}
@php
    ['email' => $email, 'phone' => $phone, 'hours' => $hours, 'facebook' => $facebook] = $contact;
@endphp

<style>
    #contact {
        background: radial-gradient(circle at center, #0e2e45 0%, #05111a 60%);
        position: relative;
    }

    .contact-card {
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(25px);
        -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.5);
    }

    .contact-icon-box {
        width: 48px;
        height: 48px;
        flex-shrink: 0;
        background: rgba(255, 197, 8, 0.1);
        color: #ffc508;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .contact-item:hover .contact-icon-box {
        background: #ffc508;
        color: #05111a;
        transform: rotate(-10deg);
    }

    /* Lined up under the heading, past the icon. */
    .contact-item p {
        padding-left: calc(48px + 1rem);
    }

    .contact-item a {
        color: #fff;
        text-decoration: none;
        font-weight: 500;
        word-break: break-word;
    }

    .contact-item a:hover {
        color: #ffc508;
    }

    @media (min-width: 768px) {
        .contact-divider {
            border-left: 1px solid rgba(255, 255, 255, 0.1);
        }
    }

    @media (max-width: 575.98px) {
        .contact-item p {
            padding-left: calc(40px + 1rem);
        }
    }
</style>

<section id="contact" class="py-5 min-vh-100 d-flex align-items-center position-relative overflow-hidden">
    <!-- Top Fade for Seamless Transition -->
    <div class="position-absolute top-0 start-0 w-100"
        style="height: 150px; background: linear-gradient(to top, transparent 0%, #05111a 100%); z-index: 1; pointer-events: none;">
    </div>
    <!-- Ambient Background Elements -->
    <div class="position-absolute top-50 start-50 translate-middle rounded-circle"
        style="width: 1000px; height: 1000px; background: radial-gradient(circle, rgba(14, 46, 69, 0.2) 0%, transparent 60%); filter: blur(120px); z-index: 0;">
    </div>

    <div class="container py-5 position-relative z-2">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center mb-5">
                <span class="badge bg-opacity-10 bg-white text-white border border-white border-opacity-10 px-3 py-2 rounded-pill mb-3">
                    <i class="bi text-accent bi-telephone-fill me-2"></i> Contact Us
                </span>
                <h2 class="display-4 fw-bold mt-2 text-white mb-3">Get in <span class="text-gradient-gold">Touch</span>
                </h2>
                <p class="text-white-50 lead fw-light">Questions about a product or an order? Visit the FabLab, or
                    reach us below.</p>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="contact-card rounded-4 p-4 p-lg-5 overflow-hidden position-relative">
                    <div class="row g-5 position-relative z-1">
                        <!-- Where and how -->
                        <div class="col-md-6 d-flex flex-column gap-4">
                            <div class="contact-item">
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <div class="contact-icon-box"><i class="bi bi-geo-alt-fill fs-5"></i></div>
                                    <h5 class="fw-bold mb-0 text-white">Visit Us</h5>
                                </div>
                                <p class="text-white-50 mb-0 fw-light">
                                    CSPC Fabrication Laboratory (FabLab)<br>
                                    Camarines Sur Polytechnic Colleges<br>
                                    Nabua, Camarines Sur
                                    @if ($hours)
                                        <br>{{ $hours }}
                                    @endif
                                </p>
                            </div>

                            @if ($email)
                                <div class="contact-item">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <div class="contact-icon-box"><i class="bi bi-envelope-fill fs-5"></i></div>
                                        <h5 class="fw-bold mb-0 text-white">Email Us</h5>
                                    </div>
                                    <p class="text-white-50 mb-0 fw-light"><a href="mailto:{{ $email }}">{{ $email }}</a></p>
                                </div>
                            @endif

                            @if ($phone)
                                <div class="contact-item">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <div class="contact-icon-box"><i class="bi bi-telephone-fill fs-5"></i></div>
                                        <h5 class="fw-bold mb-0 text-white">Call or Text</h5>
                                    </div>
                                    <p class="text-white-50 mb-0 fw-light"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></p>
                                </div>
                            @endif

                            @if ($facebook)
                                <div class="contact-item">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <div class="contact-icon-box"><i class="bi bi-facebook fs-5"></i></div>
                                        <h5 class="fw-bold mb-0 text-white">Facebook</h5>
                                    </div>
                                    <p class="text-white-50 mb-0 fw-light"><a href="{{ $facebook }}" target="_blank" rel="noopener">Message us on Facebook</a></p>
                                </div>
                            @endif
                        </div>

                        <!-- Questions about an order -->
                        <div class="col-md-6 d-flex flex-column justify-content-center contact-divider ps-md-5">
                            <h4 class="fw-bold mb-3 text-white">Already ordered?</h4>
                            <p class="text-white-50 fw-light mb-4">
                                Every order you place shows its status in My Orders, and you get updates by email or
                                SMS, whichever you chose at checkout.
                            </p>
                            {{-- A guest is asked to sign in, then lands on My Orders. --}}
                            @auth
                                @if (auth()->user()->role === 'customer')
                                    <a href="{{ route('customer.orders.index') }}" class="btn btn-accent px-4 py-3 fw-bold rounded-3 align-self-start">
                                        <i class="bi bi-receipt me-2"></i>Open My Orders
                                    </a>
                                @else
                                    <a href="{{ route(auth()->user()->homeRoute()) }}" class="btn btn-accent px-4 py-3 fw-bold rounded-3 align-self-start">
                                        Go to Dashboard
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('customer.orders.index') }}" class="btn btn-accent px-4 py-3 fw-bold rounded-3 align-self-start">
                                    <i class="bi bi-receipt me-2"></i>Sign in to see your orders
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Bottom Fade for Seamless Transition -->
    <div class="position-absolute bottom-0 start-0 w-100"
        style="height: 150px; background: linear-gradient(to bottom, transparent 0%, #05111a 100%); z-index: 1; pointer-events: none;">
    </div>
</section>
