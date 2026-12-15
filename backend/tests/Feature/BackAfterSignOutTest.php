<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

/**
 * Signing out and pressing Back must not show the page again. The browser
 * is told never to keep a signed-in page (no-store), and a page it restores
 * from its back-forward memory anyway reloads, so the server answers, and
 * after sign-out it answers with the sign-in page.
 */
class BackAfterSignOutTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'fullname' => ucfirst($role), 'email' => "{$role}@example.test", 'password' => null,
            'role' => $role, 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_a_signed_in_page_is_never_kept_by_the_browser(): void
    {
        foreach (['customer' => '/customer/orders', 'staff' => '/staff/dashboard', 'admin' => '/admin/dashboard'] as $role => $page) {
            $response = $this->actingAs($this->user($role))->get($page)->assertOk();

            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'), $page);
            $this->assertSame('no-cache', $response->headers->get('Pragma'), $page);
            // A page restored from memory anyway reloads.
            $response->assertSee('if (event.persisted) window.location.reload();', false);

            auth('web')->logout();
        }
    }

    public function test_after_signing_out_the_page_sends_you_to_sign_in(): void
    {
        $this->actingAs($this->user('customer'))->get('/customer/orders')->assertOk();

        $this->post('/logout')->assertRedirect('/login');

        // A test reuses one app for every request, and Sanctum's guard keeps
        // the user it found; a browser's next request starts afresh.
        $this->app['auth']->forgetGuards();

        $this->get('/customer/orders')->assertRedirect(route('login'));
    }

    public function test_pages_for_visitors_can_still_be_kept(): void
    {
        $this->acceptPrivacyPolicy();
        foreach (['/', '/login'] as $page) {
            $response = $this->get($page)->assertOk();

            $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'), $page);
            $response->assertDontSee('if (event.persisted) window.location.reload();', false);
        }
    }
}
