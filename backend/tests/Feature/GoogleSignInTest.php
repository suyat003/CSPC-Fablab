<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * ICTU: "Dapat daw direct na sa google account wala ng sign up or email and
 * password." Sign-in is by Google only. The first sign-in makes a customer;
 * every later one finds the account by its email, whatever its role.
 */
class GoogleSignInTest extends TestCase
{
    use FakesGoogleSignIn;
    use RefreshDatabase;

    public function test_the_login_page_offers_google_and_nothing_else(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('auth.google'), false)
            ->assertSee('Continue with Google')
            ->assertDontSee('type="password"', false)
            ->assertDontSee('Sign Up')
            ->assertDontSee('Forgot Password');
    }

    /**
     * A refused sign-in (a disabled account, Google failing) says why on the
     * card, where it stays. It used to be a toast gone in five seconds.
     */
    public function test_a_refused_sign_in_says_why_on_the_card(): void
    {
        $this->withSession(['error' => 'Your account has been disabled. Please contact support.'])
            ->get('/login')
            ->assertOk()
            ->assertSee('<span>Your account has been disabled. Please contact support.</span>', false)
            ->assertDontSee('showToast("Your account has been disabled', false);

        // Every other page still shows its messages as toasts.
        $this->withSession(['error' => 'Something went wrong.'])
            ->get('/privacy-policy')
            ->assertSee('showToast("Something went wrong.", \'error\')', false);
    }

    public function test_the_old_sign_up_and_reset_pages_send_visitors_to_sign_in(): void
    {
        foreach (['/register', '/forgot-password', '/forgot-password/verify', '/reset-password'] as $page) {
            $this->get($page)->assertRedirect('/login');
        }

        // The old forms posted here; nothing takes an email and password now.
        $this->post('/login', ['email' => 'someone@example.test', 'password' => 'password'])
            ->assertStatus(405);
        $this->assertGuest();
    }

    public function test_a_first_sign_in_makes_a_verified_customer_and_asks_for_a_number(): void
    {
        $this->returnFromGoogle('maria.santos@my.cspc.edu.ph', 'Maria Santos')
            ->assertRedirect(route('profile.complete'));

        $user = User::where('email', 'maria.santos@my.cspc.edu.ph')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('customer', $user->role);
        $this->assertSame('Maria Santos', $user->fullname);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('https://lh3.googleusercontent.com/a/test-photo', $user->photo);
    }

    public function test_staff_and_admins_sign_in_with_google_into_their_own_area(): void
    {
        $admin = $this->account('admin', 'head@cspc.edu.ph');
        $this->returnFromGoogle('head@cspc.edu.ph')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        auth()->logout();

        $staff = $this->account('staff', 'clerk@cspc.edu.ph');
        $this->returnFromGoogle('clerk@cspc.edu.ph')->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    /**
     * An admin can make an account for someone before their first sign-in.
     * It isn't verified until Google proves the email, at that first sign-in.
     */
    public function test_the_first_sign_in_completes_an_account_made_for_its_owner(): void
    {
        $staff = $this->account('staff', 'new.staff@cspc.edu.ph', ['email_verified_at' => null, 'photo' => null]);

        $this->returnFromGoogle('new.staff@cspc.edu.ph', 'Somebody Else')
            ->assertRedirect(route('staff.dashboard'));

        $staff->refresh();
        $this->assertNotNull($staff->email_verified_at);
        $this->assertSame('https://lh3.googleusercontent.com/a/test-photo', $staff->photo);
        $this->assertSame('Lab Person', $staff->fullname, 'The name the admin gave is kept.');
        $this->get(route('staff.dashboard'))->assertOk();
    }

    /**
     * Access is granted on either channel, so a customer verified by email and
     * carrying an unconfirmed phone number goes straight to the shop.
     */
    public function test_an_email_verified_customer_with_an_unproven_phone_goes_to_the_shop(): void
    {
        $customer = $this->account('customer', 'buyer@my.cspc.edu.ph', ['phone_verified' => false]);

        $this->returnFromGoogle('buyer@my.cspc.edu.ph')->assertRedirect(route('customer.shop'));
        $this->assertAuthenticatedAs($customer);
    }

    /**
     * The account is found by its email, so the email must be one Google has
     * confirmed. Otherwise anyone could put an account's address on a Google
     * account and sign in as its owner.
     */
    public function test_an_email_google_has_not_confirmed_signs_nobody_in(): void
    {
        $admin = $this->account('admin', 'head@cspc.edu.ph');

        $this->returnFromGoogle('head@cspc.edu.ph', confirmed: false)
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        $this->returnFromGoogle('stranger@example.test', confirmed: false)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'stranger@example.test']);
        $this->assertSame(1, User::count());
        $this->assertSame('admin', $admin->refresh()->role);
    }

    public function test_a_disabled_account_is_turned_away(): void
    {
        $this->account('customer', 'banned@my.cspc.edu.ph', ['status' => 'disabled']);

        $this->returnFromGoogle('banned@my.cspc.edu.ph')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your account has been disabled. Please contact support.');
        $this->assertGuest();
    }

    /**
     * Sign-in finds the account by its Google email, so a profile can't change
     * it: the owner would be locked out, and could take someone else's address.
     */
    public function test_no_profile_can_change_the_email(): void
    {
        foreach (['customer', 'staff', 'admin'] as $role) {
            $user = $this->account($role, "{$role}@cspc.edu.ph");
            Sanctum::actingAs($user);

            $this->put(route("{$role}.profile.update"), [
                'fullname' => 'Renamed',
                'email' => "taken.{$role}@gmail.com",
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertSessionHasNoErrors();

            $user->refresh();
            $this->assertSame('Renamed', $user->fullname);
            $this->assertSame("{$role}@cspc.edu.ph", $user->email);
            $this->assertNull($user->password);
        }
    }

    public function test_every_profile_shows_the_google_account_and_no_password_fields(): void
    {
        foreach (['customer' => 'customer.shop', 'staff' => 'staff.dashboard', 'admin' => 'admin.dashboard'] as $role => $page) {
            Sanctum::actingAs($this->account($role, "{$role}@cspc.edu.ph"));

            $this->get(route($page))
                ->assertOk()
                ->assertSee('Signed in with Google')
                ->assertDontSee('name="password"', false)
                ->assertDontSee('name="email"', false);
        }
    }

    private function account(string $role, string $email, array $overrides = []): User
    {
        return User::create($overrides + [
            'fullname' => 'Lab Person',
            'email' => $email,
            'password' => null,
            'role' => $role,
            'contact_number' => '09171234567',
            'phone_verified' => true,
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
    }
}
