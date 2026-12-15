<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * ICTU: "USER MANAGEMENT - dapat nakikita yung role ng hal. admin, staff."
 *
 * The Users page showed each account's role but could not change it, and
 * nothing in the app could make a staff or admin account. With Google-only
 * sign-in every new account is a customer, so roles are given here: an
 * account is added ahead of its owner's first sign-in, or an existing one is
 * moved to another role.
 */
class AdminUserRolesTest extends TestCase
{
    use FakesGoogleSignIn;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->account('admin', 'head@cspc.edu.ph', 'Lab Head');
        Sanctum::actingAs($this->admin);
    }

    public function test_the_page_shows_each_role_and_offers_add_and_change(): void
    {
        $customer = $this->account('customer', 'buyer@gmail.com', 'Buyer');

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Customer')
            ->assertSee('Add User')
            ->assertSee(route('admin.users.updateRole', $customer->id), false)
            // Nobody changes their own role, so their row has no Role button.
            ->assertDontSee(route('admin.users.updateRole', $this->admin->id), false);
    }

    public function test_an_added_staff_member_lands_in_the_staff_pages_at_first_sign_in(): void
    {
        $this->post(route('admin.users.store'), [
            'fullname' => 'New Clerk',
            'email' => 'clerk@cspc.edu.ph',
            'role' => 'staff',
        ])->assertSessionHas('success', 'Added New Clerk as Staff. They sign in with Google using clerk@cspc.edu.ph.');

        $clerk = User::where('email', 'clerk@cspc.edu.ph')->sole();
        $this->assertSame('staff', $clerk->role);
        $this->assertNull($clerk->password);
        $this->assertNull($clerk->email_verified_at, 'Verified only when Google proves the email.');

        $this->get(route('admin.users.index'))->assertSee('Not signed in yet');

        // The clerk's own sign-in, in the session guard Google sign-in uses.
        $this->returnFromGoogle('clerk@cspc.edu.ph')->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($clerk, 'web');
        $this->assertNotNull($clerk->refresh()->email_verified_at);
    }

    public function test_adding_refuses_a_taken_email_or_a_customer(): void
    {
        $this->account('customer', 'buyer@gmail.com', 'Buyer');

        $this->post(route('admin.users.store'), ['fullname' => 'X', 'email' => 'buyer@gmail.com', 'role' => 'staff'])
            ->assertSessionHasErrors('email');
        $this->post(route('admin.users.store'), ['fullname' => 'X', 'email' => 'new@gmail.com', 'role' => 'customer'])
            ->assertSessionHasErrors('role');

        $this->assertSame('customer', User::where('email', 'buyer@gmail.com')->value('role'));
        $this->assertDatabaseMissing('users', ['email' => 'new@gmail.com']);
    }

    public function test_a_customer_is_moved_to_staff_and_keeps_everything_else(): void
    {
        $customer = $this->account('customer', 'buyer@gmail.com', 'Buyer');

        $this->post(route('admin.users.updateRole', $customer->id), ['role' => 'staff'])
            ->assertSessionHas('success', 'Buyer is now Staff.');

        $customer->refresh();
        $this->assertSame('staff', $customer->role);
        $this->assertSame('buyer@gmail.com', $customer->email);
        $this->assertSame('active', $customer->status);

        // Their next page is the staff area.
        Sanctum::actingAs($customer);
        $this->get(route('customer.shop'))->assertRedirect(route('staff.dashboard'));
        $this->get(route('staff.dashboard'))->assertOk();
    }

    public function test_an_admin_cannot_change_their_own_role(): void
    {
        $this->post(route('admin.users.updateRole', $this->admin->id), ['role' => 'customer'])
            ->assertSessionHas('error', 'You cannot change your own role. Ask another admin.');

        $this->assertSame('admin', $this->admin->refresh()->role);
    }

    public function test_an_unknown_role_is_refused(): void
    {
        $customer = $this->account('customer', 'buyer@gmail.com', 'Buyer');

        $this->post(route('admin.users.updateRole', $customer->id), ['role' => 'superuser'])
            ->assertSessionHasErrors('role');

        $this->assertSame('customer', $customer->refresh()->role);
    }

    public function test_only_admins_give_roles(): void
    {
        $customer = $this->account('customer', 'buyer@gmail.com', 'Buyer');

        foreach (['staff' => 'clerk@cspc.edu.ph', 'customer' => 'other@gmail.com'] as $role => $email) {
            Sanctum::actingAs($this->account($role, $email, 'Not An Admin'));

            $this->post(route('admin.users.updateRole', $customer->id), ['role' => 'admin'])->assertForbidden();
            $this->post(route('admin.users.store'), ['fullname' => 'X', 'email' => 'x@gmail.com', 'role' => 'admin'])->assertForbidden();
        }

        $this->assertSame('customer', $customer->refresh()->role);
        $this->assertDatabaseMissing('users', ['email' => 'x@gmail.com']);
    }

    private function account(string $role, string $email, string $name): User
    {
        return User::create([
            'fullname' => $name,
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
