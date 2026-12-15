<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * users:create makes a fresh server's first admin. Sign-in is by Google
 * only, so the account is just a role and the email of its owner's Google
 * account: no password.
 */
class CreateUserCommandTest extends TestCase
{
    use FakesGoogleSignIn;
    use RefreshDatabase;

    public function test_it_creates_an_admin_who_signs_in_with_google(): void
    {
        $this->artisan('users:create', [
            '--role' => 'admin',
            '--name' => 'Lab Head',
            '--email' => 'head@cspc.edu.ph',
            '--phone' => '09171234567',
        ])->assertSuccessful();

        $user = User::where('email', 'head@cspc.edu.ph')->firstOrFail();

        $this->assertSame('admin', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue((bool) $user->phone_verified);

        $this->returnFromGoogle('head@cspc.edu.ph')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_phone_number_is_optional(): void
    {
        $this->artisan('users:create', [
            '--role' => 'staff',
            '--name' => 'Lab Staff',
            '--email' => 'staff@cspc.edu.ph',
            '--phone' => '',
        ])->assertSuccessful();

        $user = User::where('email', 'staff@cspc.edu.ph')->firstOrFail();

        $this->assertSame('staff', $user->role);
        $this->assertNull($user->contact_number);
        $this->assertFalse((bool) $user->phone_verified);
    }

    public function test_it_asks_for_whatever_was_left_out(): void
    {
        $this->artisan('users:create')
            ->expectsChoice('Role', 'staff', ['admin' => 'Admin', 'staff' => 'Staff'])
            ->expectsQuestion('Email of their Google account', 'asked@cspc.edu.ph')
            ->expectsQuestion('Full name', 'Asked Staff')
            ->expectsQuestion('Mobile number (optional)', '')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'asked@cspc.edu.ph', 'role' => 'staff', 'fullname' => 'Asked Staff']);
    }

    /**
     * Someone who signed in before they were given a role already has a
     * customer account under their email. The command asks, then changes only
     * the role.
     */
    public function test_it_gives_the_role_to_an_existing_account_once_confirmed(): void
    {
        $customer = $this->customer('early@cspc.edu.ph');

        $this->artisan('users:create', ['--role' => 'admin', '--email' => 'early@cspc.edu.ph'])
            ->expectsConfirmation('early@cspc.edu.ph already has a customer account (Signed In Early). Make it an admin account?', 'yes')
            ->assertSuccessful();

        $customer->refresh();
        $this->assertSame('admin', $customer->role);
        $this->assertSame('Signed In Early', $customer->fullname);
        $this->assertSame(1, User::count());
    }

    public function test_it_leaves_an_existing_account_alone_unless_confirmed(): void
    {
        $customer = $this->customer('early@cspc.edu.ph');

        $this->artisan('users:create', ['--role' => 'staff', '--email' => 'early@cspc.edu.ph'])
            ->expectsConfirmation('early@cspc.edu.ph already has a customer account (Signed In Early). Make it a staff account?', 'no')
            ->assertFailed();

        $this->assertSame('customer', $customer->refresh()->role);
    }

    public function test_it_refuses_a_customer_role_or_a_bad_email(): void
    {
        $this->artisan('users:create', ['--role' => 'customer', '--email' => 'new@cspc.edu.ph', '--name' => 'X', '--phone' => ''])
            ->assertFailed();
        $this->artisan('users:create', ['--role' => 'staff', '--email' => 'not-an-email', '--name' => 'X', '--phone' => ''])
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    private function customer(string $email): User
    {
        return User::create([
            'fullname' => 'Signed In Early', 'email' => $email, 'password' => null,
            'role' => 'customer', 'email_verified_at' => now(), 'phone_verified' => false,
        ]);
    }
}
