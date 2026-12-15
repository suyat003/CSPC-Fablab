<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * An order is rarely placed and completed on the same day, so "today" on the
 * dashboards goes by completed_at, the moment staff hand the order over:
 * Today's Revenue on the admin's, and the completed-today count on the
 * staff's. Orders completed before the column existed take their last update.
 */
class CompletedTodayTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Carbon::setTestNow('2026-12-06 10:00:00');

        $this->customer = $this->user('customer', 'c@example.test');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_todays_revenue_is_the_orders_completed_today_whenever_placed(): void
    {
        $this->day();

        Sanctum::actingAs($this->user('admin', 'a@example.test'));

        $this->get('/admin/dashboard')->assertOk()
            ->assertViewHas('todayRevenue', fn ($revenue) => (float) $revenue === 1250.0)
            ->assertViewHas('totalRevenue', fn ($revenue) => (float) $revenue === 1650.0);
    }

    public function test_the_staff_dashboard_counts_the_orders_completed_today(): void
    {
        $this->day();

        Sanctum::actingAs($this->user('staff', 's@example.test'));

        $this->get('/staff/dashboard')->assertOk()
            ->assertViewHas('completedTodayCount', 1);
    }

    public function test_handing_an_order_over_stamps_when(): void
    {
        $paxs = $this->order('ready_for_pickup', placed: '2026-12-01 09:00:00');
        $procurement = $this->order('for_delivery', placed: '2026-11-20 09:00:00', method: Order::METHOD_PR);
        $making = $this->order('processing', placed: '2026-12-02 09:00:00');

        Sanctum::actingAs($this->user('staff', 's@example.test'));

        $this->post(route('staff.orders.updateStatus', $paxs->order_id), ['status' => 'completed'])->assertSessionHas('success');
        $this->post(route('staff.orders.updateStatus', $procurement->order_id), ['status' => 'completed'])->assertSessionHas('success');
        $this->post(route('staff.orders.updateStatus', $making->order_id), ['status' => 'ready_for_pickup'])->assertSessionHas('success');

        $this->assertSame('2026-12-06 10:00:00', $paxs->refresh()->completed_at?->toDateTimeString());
        $this->assertSame('2026-12-06 10:00:00', $procurement->refresh()->completed_at?->toDateTimeString());
        $this->assertNull($making->refresh()->completed_at, 'only completing stamps it');
    }

    public function test_orders_completed_before_the_column_take_their_last_update(): void
    {
        $done = $this->order('completed', placed: '2026-11-02 09:00:00');
        $open = $this->order('processing', placed: '2026-11-03 09:00:00');
        DB::table('orders')->update(['completed_at' => null, 'updated_at' => '2026-11-05 14:30:00']);

        $migration = require database_path('migrations/2026_12_06_100001_add_completed_at_to_orders_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame('2026-11-05 14:30:00', $done->refresh()->completed_at?->toDateTimeString());
        $this->assertNull($open->refresh()->completed_at);
    }

    /**
     * One order completed today though placed last week, one completed
     * yesterday though touched today, and one placed today still in work.
     */
    private function day(): void
    {
        $this->order('completed', placed: '2026-11-29 09:00:00', completed: '2026-12-06 08:15:00', total: 1250);
        $this->order('completed', placed: '2026-12-03 09:00:00', completed: '2026-12-05 16:00:00', total: 400,
            updated: '2026-12-06 07:00:00');
        $this->order('processing', placed: '2026-12-06 09:00:00', total: 900);
    }

    private function order(
        string $status,
        string $placed,
        ?string $completed = null,
        float $total = 100,
        ?string $updated = null,
        string $method = Order::METHOD_CASH,
    ): Order {
        return Order::forceCreate([
            'order_number' => 'ORDR-' . strtoupper(uniqid()),
            'user_id' => $this->customer->id,
            'status' => $status,
            'payment_method' => $method,
            'total_amount' => $total,
            'created_at' => $placed,
            'updated_at' => $updated ?? $completed ?? $placed,
            'completed_at' => $completed,
        ]);
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'fullname' => ucfirst($role), 'email' => $email, 'password' => 'password',
            'role' => $role, 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
    }
}
