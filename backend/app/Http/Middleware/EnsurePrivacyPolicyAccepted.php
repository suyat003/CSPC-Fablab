<?php

namespace App\Http\Middleware;

use App\Support\PrivacyPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Show a visitor the Privacy Policy before the page they asked for.
 *
 * A browser that hasn't accepted the policy is sent to /privacy-policy,
 * where the Accept button brings it back to the page it was stopped on
 * (PrivacyPolicyController::accept). It guards the landing page, and the
 * start of Google sign-in so nobody signs in without accepting.
 *
 * Someone signed in goes through: they accepted on the way in. The policy
 * itself, the sign-in page, Google's callback and the signed-in pages don't
 * use it.
 */
class EnsurePrivacyPolicyAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        if (PrivacyPolicy::acceptedBy($request)) {
            return $next($request);
        }

        $request->session()->put(PrivacyPolicy::INTENDED, $request->fullUrl());

        return redirect()->route('privacy');
    }
}
