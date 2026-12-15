<?php

namespace App\Http\Controllers;

use App\Support\PrivacyPolicy;
use Illuminate\Http\Request;

/**
 * The Privacy Policy page, and its Accept button.
 *
 * Anyone can read the policy at /privacy-policy. A visitor who hasn't
 * accepted it in this browser also gets an Accept button there, and
 * EnsurePrivacyPolicyAccepted sends them to it before the landing page or
 * Google sign-in. Accepting is remembered for about a year
 * (App\Support\PrivacyPolicy), and takes the visitor on to the page they
 * were stopped on, or else the landing page.
 */
class PrivacyPolicyController extends Controller
{
    public function show(Request $request)
    {
        return view('legal.privacy-policy', [
            'askToAccept' => ! PrivacyPolicy::acceptedBy($request),
        ]);
    }

    public function accept(Request $request)
    {
        $stoppedOn = $request->session()->pull(PrivacyPolicy::INTENDED);

        return redirect()->to(is_string($stoppedOn) ? $stoppedOn : route('landing'))
            ->withCookie(PrivacyPolicy::acceptedCookie());
    }
}
