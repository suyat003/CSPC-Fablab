<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * users:set-admin-email lets whoever runs the server give the admin account
 * another Google email from the terminal (./fablab.sh set-admin-email).
 * Sign-in finds the account by its email, so the new email signs in to it
 * and the old one stops.
 */
class SetAdminEmailCommandTest extends TestCase
{
    use FakesGoogleSignIn;
    use RefreshDatabase;

    public function test_the_admin_account_moves_to_the_new_google_email(): void
    {
        $admin = $this->account('admin@gmail.com', 'admin', 'Demo Admin', [
            'photo' => 'https://lh3.googleusercontent.com/a/old-owner',
        ]);

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph'])
            ->expectsConfirmation('Change the admin account admin@gmail.com to head@cspc.edu.ph?', 'yes')
            ->expectsOutputToContain('admin@gmail.com no longer signs in to it.')
            ->assertSuccessful();

        $admin->refresh();
        $this->assertSame('head@cspc.edu.ph', $admin->email);
        $this->assertSame('admin', $admin->role);
        $this->assertSame('Demo Admin', $admin->fullname);
        $this->assertSame(1, User::count());

        // The new email signs in to the admin account, with its own picture.
        $this->returnFromGoogle('head@cspc.edu.ph', avatar: 'https://lh3.googleusercontent.com/a/new-owner')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertSame('https://lh3.googleusercontent.com/a/new-owner', $admin->refresh()->photo);

        auth('web')->logout();

        // The old email is a stranger now: it gets a customer account of its own.
        $this->returnFromGoogle('admin@gmail.com');
        $stranger = User::where('email', 'admin@gmail.com')->sole();
        $this->assertSame('customer', $stranger->role);
        $this->assertNotSame($admin->id, $stranger->id);
    }

    public function test_an_uploaded_photo_stays_with_the_account(): void
    {
        $admin = $this->account('admin@gmail.com', 'admin', 'Demo Admin', [
            'photo' => 'profile-photos/lab.jpg',
        ]);

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph'])
            ->expectsConfirmation('Change the admin account admin@gmail.com to head@cspc.edu.ph?', 'yes')
            ->assertSuccessful();

        $this->assertSame('profile-photos/lab.jpg', $admin->refresh()->photo);
    }

    public function test_a_disabled_admin_account_is_active_again(): void
    {
        $admin = $this->account('admin@gmail.com', 'admin', 'Demo Admin', ['status' => 'disabled']);

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph'])
            ->expectsConfirmation('Change the admin account admin@gmail.com to head@cspc.edu.ph?', 'yes')
            ->expectsOutputToContain('it is active again')
            ->assertSuccessful();

        $this->assertSame('active', $admin->refresh()->status);
    }

    public function test_with_several_admins_it_asks_which_one(): void
    {
        $first = $this->account('first@cspc.edu.ph', 'admin', 'First Admin');
        $second = $this->account('second@cspc.edu.ph', 'admin', 'Second Admin');

        $this->artisan('users:set-admin-email')
            ->expectsChoice('Which admin account gets the new email?', 'second@cspc.edu.ph', [
                'first@cspc.edu.ph' => 'first@cspc.edu.ph (First Admin)',
                'second@cspc.edu.ph' => 'second@cspc.edu.ph (Second Admin)',
            ])
            ->expectsQuestion('Email of the Google account the admin signs in with from now on', 'new@cspc.edu.ph')
            ->expectsConfirmation('Change the admin account second@cspc.edu.ph to new@cspc.edu.ph?', 'yes')
            ->assertSuccessful();

        $this->assertSame('first@cspc.edu.ph', $first->refresh()->email);
        $this->assertSame('new@cspc.edu.ph', $second->refresh()->email);
    }

    public function test_from_names_the_admin_account_to_change(): void
    {
        $first = $this->account('first@cspc.edu.ph', 'admin', 'First Admin');
        $second = $this->account('second@cspc.edu.ph', 'admin', 'Second Admin');

        $this->artisan('users:set-admin-email', ['email' => 'new@cspc.edu.ph', '--from' => 'FIRST@cspc.edu.ph'])
            ->expectsConfirmation('Change the admin account first@cspc.edu.ph to new@cspc.edu.ph?', 'yes')
            ->assertSuccessful();

        $this->assertSame('new@cspc.edu.ph', $first->refresh()->email);
        $this->assertSame('second@cspc.edu.ph', $second->refresh()->email);
    }

    /**
     * The new admin signed in before, so their email already has a customer
     * account. That account becomes the admin, and the old admin account is
     * disabled, once confirmed.
     */
    public function test_an_email_with_an_account_already_becomes_the_admin(): void
    {
        $old = $this->account('admin@gmail.com', 'admin', 'Demo Admin');
        $head = $this->account('head@cspc.edu.ph', 'customer', 'Lab Head');

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph'])
            ->expectsOutputToContain('already has a customer account (Lab Head)')
            ->expectsConfirmation('Go ahead?', 'yes')
            ->assertSuccessful();

        $this->assertSame('admin', $head->refresh()->role);
        $this->assertSame('disabled', $old->refresh()->status);
        // Its orders and history stay under the old email.
        $this->assertSame('admin@gmail.com', $old->email);

        $this->returnFromGoogle('head@cspc.edu.ph')->assertRedirect(route('admin.dashboard'));
        auth('web')->logout();

        $this->returnFromGoogle('admin@gmail.com')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_the_hand_over_changes_nothing_unless_confirmed(): void
    {
        $old = $this->account('admin@gmail.com', 'admin', 'Demo Admin');
        $head = $this->account('head@cspc.edu.ph', 'customer', 'Lab Head');

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph'])
            ->expectsConfirmation('Go ahead?', 'no')
            ->assertFailed();

        $this->assertSame('customer', $head->refresh()->role);
        $this->assertSame('active', $old->refresh()->status);
    }

    public function test_with_no_admin_yet_it_makes_one(): void
    {
        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph'])
            ->expectsQuestion('Full name', 'Lab Head')
            ->expectsQuestion('Mobile number (optional)', '')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'head@cspc.edu.ph',
            'role' => 'admin',
            'fullname' => 'Lab Head',
            'status' => 'active',
        ]);
    }

    public function test_it_lists_the_other_staff_and_admins_who_can_sign_in(): void
    {
        $this->account('admin@gmail.com', 'admin', 'Demo Admin');
        $this->account('another@cspc.edu.ph', 'admin', 'Another Admin');
        $this->account('staff@gmail.com', 'staff', 'Demo Staff');
        $this->account('gone@cspc.edu.ph', 'staff', 'Left Already', ['status' => 'disabled']);

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph', '--from' => 'admin@gmail.com'])
            ->expectsConfirmation('Change the admin account admin@gmail.com to head@cspc.edu.ph?', 'yes')
            ->expectsOutputToContain('another@cspc.edu.ph (admin, Another Admin)')
            ->expectsOutputToContain('staff@gmail.com (staff, Demo Staff)')
            ->doesntExpectOutputToContain('gone@cspc.edu.ph (staff')
            ->assertSuccessful();
    }

    public function test_it_refuses_a_bad_email_or_an_account_that_is_not_an_admin(): void
    {
        $admin = $this->account('admin@gmail.com', 'admin', 'Demo Admin');
        $this->account('staff@cspc.edu.ph', 'staff', 'Lab Staff');

        $this->artisan('users:set-admin-email', ['email' => 'not-an-email'])->assertFailed();

        $this->artisan('users:set-admin-email', ['email' => 'new@cspc.edu.ph', '--from' => 'staff@cspc.edu.ph'])
            ->expectsOutputToContain('staff@cspc.edu.ph is not one of the admin accounts above.')
            ->assertFailed();

        $this->assertSame('admin@gmail.com', $admin->refresh()->email);
    }

    public function test_the_same_email_changes_nothing(): void
    {
        $this->account('admin@gmail.com', 'admin', 'Demo Admin');

        $this->artisan('users:set-admin-email', ['email' => 'Admin@gmail.com'])
            ->expectsOutputToContain('Nothing changed.')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
    }

    /**
     * Without a terminal (a script, or docker exec -T) nobody can answer, so
     * it says what it needs rather than guess.
     */
    public function test_without_a_terminal_it_does_not_guess(): void
    {
        $this->account('first@cspc.edu.ph', 'admin', 'First Admin');
        $this->account('second@cspc.edu.ph', 'admin', 'Second Admin');

        $this->artisan('users:set-admin-email', ['email' => 'new@cspc.edu.ph', '--no-interaction' => true])
            ->expectsOutputToContain('There are several admin accounts.')
            ->assertFailed();

        $this->artisan('users:set-admin-email', ['--from' => 'first@cspc.edu.ph', '--no-interaction' => true])
            ->expectsOutputToContain('Give the new email too')
            ->assertFailed();

        $this->assertSame(0, User::where('email', 'new@cspc.edu.ph')->count());

        // Handing the admin to another account always needs a yes.
        $customer = $this->account('head@cspc.edu.ph', 'customer', 'Lab Head');

        $this->artisan('users:set-admin-email', ['email' => 'head@cspc.edu.ph', '--from' => 'first@cspc.edu.ph', '--no-interaction' => true])
            ->expectsOutputToContain('This one needs a yes')
            ->assertFailed();

        $this->assertSame('customer', $customer->refresh()->role);
    }

    /** @param  array<string, mixed>  $extra */
    private function account(string $email, string $role, string $name, array $extra = []): User
    {
        // $extra first: with +, the left-hand array wins.
        return User::create($extra + [
            'fullname' => $name, 'email' => $email, 'password' => null, 'role' => $role,
            'email_verified_at' => now(), 'phone_verified' => false, 'status' => 'active',
        ]);
    }
}
