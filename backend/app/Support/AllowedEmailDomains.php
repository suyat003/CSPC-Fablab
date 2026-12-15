<?php

namespace App\Support;

/**
 * Which Google accounts may sign in as a customer.
 *
 * What it is for: customers sign in with a CSPC school Google account
 * (@my.cspc.edu.ph) or a Gmail account (@gmail.com), and no other (asked
 * for on 2026-11-30). AuthController::handleGoogleCallback turns any other
 * account away before it makes or opens a customer account.
 *
 * How it works: the domains come from GOOGLE_ALLOWED_DOMAINS
 * (config/fablab.php), comma-separated, with my.cspc.edu.ph,gmail.com when
 * it is not set. Blank lets any Google account in. A domain matches the
 * part after the @ exactly, ignoring case: my.cspc.edu.ph lets
 * juan@my.cspc.edu.ph in, not juan@cspc.edu.ph or juan@x.my.cspc.edu.ph.
 *
 * Staff and admins are not checked. An admin gave them their role on
 * purpose (the Users page or `php artisan users:create`), whatever address
 * they use.
 */
class AllowedEmailDomains
{
    /**
     * The allowed domains, lowercase and without the @. Empty means any.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $domains = array_map(
            fn (string $domain) => strtolower(ltrim(trim($domain), '@')),
            explode(',', (string) config('fablab.allowed_email_domains'))
        );

        return array_values(array_unique(array_filter($domains)));
    }

    /** Whether sign-in is limited to some domains at all. */
    public static function restricted(): bool
    {
        return self::all() !== [];
    }

    public static function allows(string $email): bool
    {
        if (! self::restricted()) {
            return true;
        }

        $at = strrpos($email, '@');

        return $at !== false && in_array(strtolower(substr($email, $at + 1)), self::all(), true);
    }

    /**
     * The domains as people read them: "@my.cspc.edu.ph or @gmail.com".
     * $wrap formats each one for HTML, and must escape it.
     */
    public static function describe(?callable $wrap = null): string
    {
        $wrap ??= fn (string $domain) => $domain;
        $domains = array_map(fn (string $domain) => $wrap('@' . $domain), self::all());
        $last = array_pop($domains);

        return $domains === [] ? (string) $last : implode(', ', $domains) . ' or ' . $last;
    }
}
