<?php

namespace Tests\Concerns;

use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;

/**
 * Stands in for Google at the end of a sign-in: the callback then reads the
 * account Google would have sent back, without leaving the test.
 */
trait FakesGoogleSignIn
{
    /**
     * Come back from Google as the owner of $email, and follow nothing.
     *
     * @param  bool  $confirmed  whether Google says it has confirmed the email
     */
    protected function returnFromGoogle(string $email, string $name = 'Maria Santos', bool $confirmed = true, ?string $avatar = 'https://lh3.googleusercontent.com/a/test-photo')
    {
        $googleUser = (new GoogleUser)
            ->setRaw(['sub' => '1234567890', 'email' => $email, 'email_verified' => $confirmed])
            ->map([
                'id' => '1234567890',
                'name' => $name,
                'email' => $email,
                'avatar' => $avatar,
            ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        // once(): a second sign-in in the same test gets its own answer
        // instead of the first one's.
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        return $this->get('/auth/google/callback?state=test&code=test');
    }
}
