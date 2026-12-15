<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The Privacy Policy's date, and whether a visitor has accepted it.
 *
 * What it is for: a visitor reads and accepts the Privacy Policy before the
 * landing page opens, once per browser (asked for on 2026-12-06).
 * EnsurePrivacyPolicyAccepted sends them to the policy, and
 * PrivacyPolicyController::accept remembers the answer.
 *
 * How it works: Accept sets a cookie for about a year. It holds the date of
 * the policy that was accepted, so moving UPDATED when the policy changes
 * asks every browser again. Someone signed in counts as having accepted,
 * since starting a Google sign-in needs it first.
 */
class PrivacyPolicy
{
    /** The policy's "Last updated" date. Move it whenever the policy changes. */
    public const UPDATED = '2026-11-29';

    /** The cookie Accept sets. Laravel encrypts it, like every cookie. */
    public const COOKIE = 'fablab-privacy-accepted';

    /** How long a browser stays accepted: about a year, in minutes. */
    public const REMEMBER_MINUTES = 60 * 24 * 365;

    /**
     * Where the session keeps the page a visitor was stopped on. It is not
     * url.intended, which holds the page to open after sign-in.
     */
    public const INTENDED = 'privacy.intended';

    public static function acceptedBy(Request $request): bool
    {
        return $request->user() !== null || $request->cookie(self::COOKIE) === self::UPDATED;
    }

    public static function acceptedCookie(): Cookie
    {
        return cookie(self::COOKIE, self::UPDATED, self::REMEMBER_MINUTES);
    }

    /** UPDATED as the page shows it: "29 November 2026". */
    public static function updatedOn(): string
    {
        return Carbon::parse(self::UPDATED)->format('j F Y');
    }
}
