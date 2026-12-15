<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AllowedEmailDomains;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

/**
 * Signing in and out.
 *
 * What it is for: FabLab signs everyone in with Google, and only with Google.
 * There is no sign-up form and no password; ICTU asked for it on 2026-11-29.
 *
 * How it works: the login page's one button sends the visitor to Google
 * (redirectToGoogle). Google sends them back to handleGoogleCallback with
 * their name, photo and confirmed email. The account is found by that email.
 * If there is none, a customer account is made on the spot. Staff and admin
 * accounts are customers given a role on the Users page, or accounts that
 * `php artisan users:create` made before their owner's first sign-in.
 *
 * Customers must use a CSPC school account or Gmail, @my.cspc.edu.ph and
 * @gmail.com by default (GOOGLE_ALLOWED_DOMAINS, see
 * App\Support\AllowedEmailDomains). Staff and admins can use any Google
 * account.
 *
 * Because the email is what ties a person to their account, the profile
 * pages show it but never change it.
 */
class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Ask a Google-created customer for the one detail Google doesn't provide.
     * Skippable, so it never blocks anyone from the shop.
     */
    public function showCompleteProfile()
    {
        if (filled(auth()->user()->contact_number)) {
            return redirect()->intended(route(auth()->user()->homeRoute()));
        }

        return view('auth.complete-profile');
    }

    /**
     * "Skip for now" on the phone prompt and on the code page: go on to the
     * page the visitor was opening before they signed in, or else home.
     *
     * A guest who opens a customer page, such as Customize on the landing
     * page's catalogue, is sent to /login, and Laravel keeps the page they
     * wanted in the session (`url.intended`). The Google callback goes back
     * to it. A first sign-in stops on the way for a phone number and its
     * code, so both of those steps end in redirect()->intended() as well
     * (here, showCompleteProfile and OtpController::verify), or the page
     * would be lost.
     */
    public function continueToIntended(Request $request)
    {
        return redirect()->intended(route($request->user()->homeRoute()));
    }

    public function storeCompleteProfile(Request $request)
    {
        $validated = $request->validate([
            'contact_number' => ['required', 'string', 'max:20'],
        ]);

        $user = $request->user();
        $user->contact_number = $validated['contact_number'];
        // A number typed in is not a number proven. The account is already
        // verified by its Google email, so proving the phone is offered, not
        // forced: the code page has a Skip for now.
        $user->phone_verified = false;
        $user->save();

        \App\Support\PhoneVerification::send($user, 'sms');

        return redirect()->route('verify.code')
            ->with('verification_mode', 'sms')
            ->with('success', 'Number saved. Enter the code we texted to verify it, or skip for now.');
    }

    public function redirectToGoogle(Request $request)
    {
        // Google comes back to the address GOOGLE_REDIRECT_URI names. Begun
        // on another address for the same site (127.0.0.1 against localhost,
        // which is what `php artisan serve` prints; an IP against the domain),
        // the browser keeps this session under the first address and never
        // sends it to the second, so the callback can't match the sign-in it
        // started and the first try always failed. So begin on the
        // callback's address, carrying the page they were heading to.
        if ($there = $this->callbackAddressIfElsewhere($request)) {
            return redirect()->away($there);
        }

        // Moved here from another address: the page they were heading to.
        $next = (string) $request->query('next', '');
        if ($this->isPathOnThisSite($next)) {
            $request->session()->put('url.intended', url($next));
        }

        return Socialite::driver('google')
            // Always show Google's account chooser. Without it, someone
            // signed in to Google with a personal account (or on a shared
            // lab computer) goes straight through as that account, and is
            // turned away again and again with no way to pick their school
            // account.
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    /**
     * Where Google sends the visitor back: sign them in, making a customer
     * account the first time.
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            // Say why in the log; the visitor only needs to know to try again.
            \Illuminate\Support\Facades\Log::warning('Google sign-in failed: ' . $e::class . ($e->getMessage() !== '' ? ': ' . $e->getMessage() : ''));

            return redirect()->route('login')->with('error', $e instanceof \Laravel\Socialite\Two\InvalidStateException
                ? "Google sign-in couldn't be matched to this browser, or took too long. Please try again."
                : 'Google authentication failed.');
        }

        // The account is matched on its email, so the email has to be one
        // Google has confirmed belongs to whoever is signing in. Without
        // that check, anyone could open someone else's account by putting
        // its address on a Google account.
        $email = (string) $googleUser->getEmail();
        $confirmed = filter_var($googleUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || ! $confirmed) {
            return redirect()->route('login')->with('error', 'Google has not confirmed the email address on that account, so it cannot be used to sign in.');
        }

        $user = User::where('email', $email)->first();

        if ($user && $user->status === 'disabled') {
            return redirect()->route('login')->with('error', 'Your account has been disabled. Please contact support.');
        }

        // Customers sign in only from the allowed domains (GOOGLE_ALLOWED_DOMAINS,
        // see AllowedEmailDomains). That includes a customer account from
        // before the rule. Staff and admins keep the address an admin gave
        // the role to.
        $staffOrAdmin = $user && in_array($user->role, ['staff', 'admin'], true);

        if (! $staffOrAdmin && ! AllowedEmailDomains::allows($email)) {
            return redirect()->route('login')->with('error', sprintf(
                "Only %s Google accounts can sign in here, and %s isn't one. Try again and choose another account.",
                AllowedEmailDomains::describe(),
                $email
            ));
        }

        if ($user) {
            // Google has just proven the email. That also completes an
            // account an admin made for someone who had not signed in yet.
            if ($user->email_verified_at === null) {
                $user->email_verified_at = now();
            }

            if (! $user->photo && $googleUser->getAvatar()) {
                $user->photo = $googleUser->getAvatar();
            }

            $user->save();
        } else {
            $user = User::create([
                'fullname' => $googleUser->getName() ?: $email,
                'email' => $email,
                'password' => null,
                'role' => 'customer',
                'email_verified_at' => now(),
                // Google proves the email, never a phone: there isn't one yet.
                'phone_verified' => false,
                'contact_number' => '',
                'photo' => $googleUser->getAvatar(), // Store URL directly
            ]);

            \App\Support\Notifier::staffAndAdmins(new \App\Notifications\NewCustomerRegistered($user));
        }

        Auth::guard('web')->login($user);

        // A fresh session id for the signed-in visitor, so one picked up
        // before signing in can't be used to ride along.
        $request->session()->regenerate();

        // Google never gives a phone number, and a customer without one
        // can't be texted about an order, so ask for one (skippable).
        if ($user->role === 'customer' && blank($user->contact_number)) {
            return redirect()->route('profile.complete');
        }

        return redirect()->intended(route($user->homeRoute()));
    }

    /**
     * Where to begin Google sign-in when this request is on another host than
     * the one Google returns to: the same step on that host, with the page
     * the visitor was heading to as `next`. Null when the hosts match, when
     * no callback is configured, or when the request was already moved once,
     * so it can never loop.
     *
     * Only the host is compared. Cookies follow the host, not the port or
     * the scheme, and comparing the scheme could bounce forever behind a
     * proxy that hides https.
     */
    private function callbackAddressIfElsewhere(Request $request): ?string
    {
        $callback = parse_url((string) config('services.google.redirect'));
        $host = $callback['host'] ?? null;

        if ($host === null || strcasecmp($host, $request->getHost()) === 0 || $request->query('moved') === '1') {
            return null;
        }

        $root = ($callback['scheme'] ?? $request->getScheme()) . '://' . $host
            . (isset($callback['port']) ? ':' . $callback['port'] : '');

        // The session (and the page saved in it) stays behind on this host,
        // so the page goes along as a path.
        $intended = (string) $request->session()->get('url.intended', '');
        $next = '';
        if ($intended !== '') {
            $query = parse_url($intended, PHP_URL_QUERY);
            $next = (parse_url($intended, PHP_URL_PATH) ?: '/') . ($query ? '?' . $query : '');
        }

        return $root . route('auth.google', array_filter(['moved' => '1', 'next' => $next]), false);
    }

    /** A path on this site, never somewhere else: no scheme, no host, no "//". */
    private function isPathOnThisSite(string $path): bool
    {
        return str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_contains($path, '\\');
    }
}
