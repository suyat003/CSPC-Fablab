<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PrivacyPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * "Appear the Privacy Policy page first with accept button and when accept
 * it will now open the landing page." A browser that hasn't accepted the
 * policy is shown it first, and Accept opens the landing page. Starting a
 * Google sign-in asks the same, so nobody signs in without accepting. Each
 * browser is asked once, until the policy's date moves.
 */
class AcceptPrivacyPolicyFirstTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use FakesGoogleSignIn;
    use RefreshDatabase;

    private function customer(): User
    {
        return User::create([
            'fullname' => 'Maria Santos', 'email' => 'maria.santos@my.cspc.edu.ph', 'password' => null,
            'role' => 'customer', 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_a_first_visit_shows_the_policy_with_an_accept_button(): void
    {
        $this->get('/')->assertRedirect(route('privacy'));

        $this->get(route('privacy'))->assertOk()
            ->assertViewIs('legal.privacy-policy')
            ->assertSee('Last updated ' . PrivacyPolicy::updatedOn())
            ->assertSee('action="' . route('privacy.accept') . '"', false)
            ->assertSee('Accept and continue');
    }

    public function test_accepting_is_remembered_for_a_year_and_opens_the_landing_page(): void
    {
        $this->get('/');

        $response = $this->post(route('privacy.accept'))
            ->assertRedirect(route('landing'))
            ->assertCookie(PrivacyPolicy::COOKIE, PrivacyPolicy::UPDATED);

        $expires = $response->getCookie(PrivacyPolicy::COOKIE)->getExpiresTime();
        $this->assertEqualsWithDelta(now()->addYear()->getTimestamp(), $expires, 2 * 86400);

        // Accepted straight from the footer's link, it opens the landing page too.
        $this->post(route('privacy.accept'))->assertRedirect(route('landing'));
    }

    public function test_a_browser_that_accepted_opens_the_landing_page_and_reads_the_policy_without_the_button(): void
    {
        $this->acceptPrivacyPolicy();

        $this->get('/')->assertOk()->assertViewIs('landing.index');

        $this->get(route('privacy'))->assertOk()
            ->assertSee('Privacy Policy')
            ->assertDontSee('Accept and continue')
            ->assertDontSee(route('privacy.accept'), false);
    }

    /** The cookie holds the policy's date, so a new version asks again. */
    public function test_a_revised_policy_is_asked_for_again(): void
    {
        $this->withCookie(PrivacyPolicy::COOKIE, '2026-01-01')
            ->get('/')
            ->assertRedirect(route('privacy'));
    }

    public function test_starting_a_google_sign_in_asks_first_then_carries_on(): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => url('/auth/google/callback'),
        ]);
        $start = route('auth.google', ['moved' => '1', 'next' => '/customer/shop?product=3']);

        $this->get($start)->assertRedirect(route('privacy'));
        $this->post(route('privacy.accept'))->assertRedirect($start);

        $this->acceptPrivacyPolicy()->get($start)->assertRedirectContains('https://accounts.google.com/');
    }

    /**
     * A guest sent to sign in from a customer page goes back to that page
     * after Google. Asking for the policy on the way must not lose it.
     */
    public function test_the_page_wanted_before_sign_in_is_kept(): void
    {
        $this->get(route('customer.orders.index'))->assertRedirect(route('login'));

        $this->get(route('auth.google'))->assertRedirect(route('privacy'));
        $this->post(route('privacy.accept'))->assertRedirect(route('auth.google'));

        $this->assertSame(route('customer.orders.index'), session('url.intended'));
    }

    public function test_the_policy_the_sign_in_page_and_googles_callback_stay_open(): void
    {
        $this->get(route('privacy'))->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/up')->assertOk();

        $this->returnFromGoogle('new.customer@my.cspc.edu.ph')->assertRedirect(route('profile.complete'));
        $this->assertAuthenticated();
    }

    /** Signing in needed the policy accepted, so a signed-in visitor isn't asked. */
    public function test_someone_signed_in_is_not_asked(): void
    {
        $this->actingAs($this->customer());

        $this->get('/')->assertOk()->assertViewIs('landing.index');
        $this->get(route('privacy'))->assertOk()->assertDontSee('Accept and continue');
    }
}
