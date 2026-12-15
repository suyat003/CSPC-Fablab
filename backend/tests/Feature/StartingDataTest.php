<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SupplierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * setup:starting-data, which fablab-app runs each time it starts, so that
 * docker/.env alone can make the admin (FABLAB_ADMIN_EMAIL) and load the
 * sample data (FABLAB_DEMO_DATA), with no command typed on the server.
 */
class StartingDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();

        config([
            'fablab.admin_email' => null,
            'fablab.admin_name' => null,
            'fablab.demo_data' => false,
        ]);
    }

    public function test_with_nothing_set_it_does_nothing(): void
    {
        $this->artisan('setup:starting-data')->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Product::count());
    }

    public function test_it_makes_the_admin_account(): void
    {
        config([
            'fablab.admin_email' => '  ICTU.Admin@cspc.edu.ph ',
            'fablab.admin_name' => 'ICTU Admin',
        ]);

        $this->artisan('setup:starting-data')->assertSuccessful();

        $admin = User::sole();
        $this->assertSame('ictu.admin@cspc.edu.ph', $admin->email);
        $this->assertSame('admin', $admin->role);
        $this->assertSame('ICTU Admin', $admin->fullname);
        $this->assertSame('active', $admin->status);
        $this->assertNull($admin->password);
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_without_a_name_the_account_is_called_admin(): void
    {
        config(['fablab.admin_email' => 'ictu@cspc.edu.ph']);

        $this->artisan('setup:starting-data')->assertSuccessful();

        $this->assertSame('Admin', User::sole()->fullname);
    }

    public function test_an_account_that_signed_in_already_becomes_the_admin(): void
    {
        $user = User::factory()->create([
            'email' => 'someone@gmail.com',
            'role' => 'customer',
            'fullname' => 'Their Google Name',
        ]);
        config(['fablab.admin_email' => 'someone@gmail.com']);

        $this->artisan('setup:starting-data')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame('admin', $user->fresh()->role);
        $this->assertSame('Their Google Name', $user->fresh()->fullname);
    }

    public function test_a_second_start_changes_nothing(): void
    {
        config(['fablab.admin_email' => 'ictu@cspc.edu.ph']);

        $this->artisan('setup:starting-data')->assertSuccessful();
        $this->artisan('setup:starting-data')->assertSuccessful();

        $this->assertSame(1, User::count());
    }

    public function test_a_disabled_account_is_not_switched_back_on(): void
    {
        // set-admin-email disables the old admin. docker/.env may still name
        // it, and a restart must not undo that.
        $old = User::factory()->create([
            'email' => 'old.admin@cspc.edu.ph',
            'role' => 'admin',
            'status' => 'disabled',
        ]);
        config(['fablab.admin_email' => 'old.admin@cspc.edu.ph']);

        $this->artisan('setup:starting-data')
            ->expectsOutputToContain('is disabled')
            ->assertSuccessful();

        $this->assertSame('disabled', $old->fresh()->status);
    }

    public function test_a_wrong_email_is_reported_and_nothing_is_made(): void
    {
        config(['fablab.admin_email' => 'not-an-email']);

        $this->artisan('setup:starting-data')
            ->expectsOutputToContain('is not an email address')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_it_loads_the_sample_data_once(): void
    {
        config([
            'fablab.demo_data' => 'true',
            'fablab.admin_email' => 'ictu@cspc.edu.ph',
        ]);

        $this->artisan('setup:starting-data')->assertSuccessful();

        $products = Product::count();
        $users = User::count();
        $this->assertGreaterThan(0, $products);
        $this->assertTrue(User::where('email', 'admin@fablab.test')->exists());
        $this->assertSame('admin', User::where('email', 'ictu@cspc.edu.ph')->value('role'));

        $this->artisan('setup:starting-data')
            ->expectsOutputToContain('already has products')
            ->assertSuccessful();

        $this->assertSame($products, Product::count());
        $this->assertSame($users, User::count());
    }

    public function test_a_catalogue_of_its_own_gets_no_samples_mixed_in(): void
    {
        $this->seed([CategorySeeder::class, SupplierSeeder::class, ProductSeeder::class]);
        $products = Product::count();
        config(['fablab.demo_data' => true]);

        $this->artisan('setup:starting-data')->assertSuccessful();

        $this->assertSame($products, Product::count());
        $this->assertFalse(User::where('email', 'admin@fablab.test')->exists());
    }

    public function test_false_in_any_spelling_loads_nothing(): void
    {
        foreach (['false', '0', 'no', 'off', ''] as $value) {
            config(['fablab.demo_data' => $value]);

            $this->artisan('setup:starting-data')->assertSuccessful();
        }

        $this->assertSame(0, Product::count());
    }
}
