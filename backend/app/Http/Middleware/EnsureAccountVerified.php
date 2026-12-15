<?php

namespace App\Http\Middleware;

use App\Support\PhoneVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keep an account that has verified nothing out of the app.
 *
 * Every role's pages need the phone or the email verified first. A Google
 * sign-in marks the email verified (Auth\AuthController), so in practice
 * every account that signs in passes; this stays as the guard that no page
 * opens for an account with neither, by typing its address. The code page,
 * sign-out and the profile prompt stay reachable, since they are how an
 * account gets verified.
 */
class EnsureAccountVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || PhoneVerification::hasVerifiedChannel($user)) {
            return $next($request);
        }

        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            abort(Response::HTTP_FORBIDDEN, 'Verify your account first: enter the code we sent you.');
        }

        return redirect()->route('verify.code')
            ->with('error', 'Verify your account to continue. Enter the code we sent you, or tap Resend Code.');
    }
}
