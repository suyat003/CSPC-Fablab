<?php

namespace Tests\Concerns;

use App\Support\PrivacyPolicy;

/**
 * Visits the site as a browser that has accepted the Privacy Policy, so the
 * landing page and Google sign-in open without showing the policy first
 * (App\Http\Middleware\EnsurePrivacyPolicyAccepted).
 */
trait AcceptsPrivacyPolicy
{
    /** Every request after this carries the cookie that Accept sets. */
    protected function acceptPrivacyPolicy(): static
    {
        return $this->withCookie(PrivacyPolicy::COOKIE, PrivacyPolicy::UPDATED);
    }
}
