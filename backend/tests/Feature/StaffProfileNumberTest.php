<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * An admin or staff member changing their own number on My Profile. The new
 * number hasn't been proven, so it is no longer marked verified, as at Google
 * sign-in. Before, the old number's "verified" carried over to the new one.
 */
class StaffProfileNumberTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return ['admin' => ['admin'], 'staff' => ['staff']];
    }

    private function signIn(string $role): User
    {
        $user = User::create([
            'fullname' => 'Person', 'email' => "{$role}@example.test", 'password' => 'password',
            'role' => $role, 'contact_number' => '09123456789', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    #[DataProvider('roles')]
    public function test_a_new_number_is_not_marked_verified(string $role): void
    {
        $user = $this->signIn($role);

        $this->put("/{$role}/profile", ['fullname' => 'Person', 'contact_number' => '09987654321'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('09987654321', $user->contact_number);
        $this->assertFalse((bool) $user->phone_verified);

        // Still signed in and working: the Google email keeps the account verified.
        $this->get("/{$role}/dashboard")->assertOk();
    }

    #[DataProvider('roles')]
    public function test_saving_the_same_number_keeps_it_verified(string $role): void
    {
        $user = $this->signIn($role);

        $this->put("/{$role}/profile", ['fullname' => 'New Name', 'contact_number' => ' 09123456789 '])
            ->assertSessionHasNoErrors();
        $this->put("/{$role}/profile", ['fullname' => 'New Name', 'contact_number' => ''])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('New Name', $user->fullname);
        $this->assertSame('09123456789', $user->contact_number);
        $this->assertTrue((bool) $user->phone_verified);
    }
}
