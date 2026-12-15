<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

/**
 * Sir Paguio asked for a dark / light switch (ICTU suggestions #10). It sits
 * in the admin, staff and customer top bars; the choice is kept in the
 * browser and applied before the page paints. The landing, sign-in and
 * privacy pages are dark by design and don't take part.
 */
class DarkModeTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::create([
            'fullname' => ucfirst($role) . ' Person', 'email' => "{$role}@fablab.test", 'password' => null,
            'role' => $role, 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);
    }

    public static function rolePages(): array
    {
        return [
            'admin' => ['admin', 'admin.dashboard'],
            'staff' => ['staff', 'staff.dashboard'],
            'customer' => ['customer', 'customer.shop'],
            'notifications' => ['customer', 'notifications.index'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('rolePages')]
    public function test_every_role_page_has_the_switch_and_the_dark_theme(string $role, string $page): void
    {
        Sanctum::actingAs($this->account($role));

        $this->get(route($page))->assertOk()
            ->assertSee('<html lang="en"  data-themeable >', false)
            ->assertSee('data-theme-toggle', false)
            // A saved choice is applied in <head>, before the page paints.
            ->assertSee("localStorage.getItem('fablab-theme') === 'dark'", false)
            ->assertSee('[data-bs-theme="dark"] .bg-white', false);
    }

    public function test_the_public_pages_keep_their_own_design(): void
    {
        // The theme's script and styles load everywhere; only a role page is
        // marked to use them, and only a role page has the button.
        $this->acceptPrivacyPolicy();
        foreach (['/', '/login', '/privacy-policy'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('<html lang="en" >', false)
                ->assertDontSee('class="navbar-action-btn theme-toggle"', false);
        }
    }
}
