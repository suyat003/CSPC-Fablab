<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

/**
 * The first Google sign-in always failed when the site was opened on another
 * address than the one Google returns to (127.0.0.1, which `php artisan
 * serve` prints, against GOOGLE_REDIRECT_URI's localhost). The browser kept
 * the session under the first address and never sent it to the second, so
 * the callback could not match the sign-in it had started. Sign-in now
 * begins on the callback's address.
 */
class GoogleSignInAddressTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Starting a sign-in needs the Privacy Policy accepted first.
        $this->acceptPrivacyPolicy();

        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);
    }

    public function test_sign_in_begun_on_another_address_moves_to_googles_return_address_first(): void
    {
        $this->get('http://127.0.0.1:8000/login/google')
            ->assertRedirect('http://localhost:8000/login/google?moved=1');
    }

    public function test_the_page_they_were_heading_to_goes_along(): void
    {
        $this->withSession(['url.intended' => 'http://127.0.0.1:8000/customer/shop?product=3'])
            ->get('http://127.0.0.1:8000/login/google')
            ->assertRedirect('http://localhost:8000/login/google?moved=1&next=' . rawurlencode('/customer/shop?product=3'));
    }

    public function test_on_googles_return_address_it_goes_to_google_and_keeps_the_page(): void
    {
        $this->get('http://localhost:8000/login/google?moved=1&next=' . rawurlencode('/customer/shop?product=3'))
            ->assertRedirectContains('https://accounts.google.com/')
            ->assertSessionHas('url.intended', 'http://localhost:8000/customer/shop?product=3');
    }

    public function test_on_the_same_address_it_goes_straight_to_google(): void
    {
        $this->get('http://localhost:8000/login/google')->assertRedirectContains('https://accounts.google.com/');
    }

    public function test_a_sign_in_is_moved_once_at_most(): void
    {
        $this->get('http://127.0.0.1:8000/login/google?moved=1')->assertRedirectContains('https://accounts.google.com/');
    }

    public function test_a_page_on_another_site_is_never_kept(): void
    {
        foreach (['//evil.example/x', 'https://evil.example/x', '/\\evil.example/x'] as $next) {
            $this->get('http://localhost:8000/login/google?moved=1&next=' . rawurlencode($next))
                ->assertRedirectContains('https://accounts.google.com/')
                ->assertSessionMissing('url.intended');
        }
    }

    public function test_a_sign_in_that_lost_its_session_says_to_try_again_and_logs_why(): void
    {
        Log::spy();
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback?state=x&code=y')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', "Google sign-in couldn't be matched to this browser, or took too long. Please try again.");

        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'InvalidStateException'));
    }
}
