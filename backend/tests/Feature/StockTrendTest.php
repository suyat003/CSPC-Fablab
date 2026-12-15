<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The admin dashboard's Stock Trend works each product's stock back from
 * today's. The cart takes the stock when an order is placed and a
 * cancellation gives it back, so an order counts on the day it was placed,
 * whatever its status now, and a cancelled one not at all.
 */
class StockTrendTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-06 10:00:00');

        $this->customer = $this->user('customer', 'c@example.test');
        $this->category = Category::create(['name' => 'Shirts', 'description' => 'x']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_an_order_counts_on_the_day_it_was_placed(): void
    {
        $shirt = $this->product('Shirt', stock: 10);

        // Still waiting on its price, three days in: the cart took its stock all the same.
        $this->order($shirt, 4, 'pending', placed: '2026-12-03 09:00:00');
        // Placed ten days ago, handed over two days ago.
        $this->order($shirt, 2, 'completed', placed: '2026-11-26 09:00:00', updated: '2026-12-04 15:00:00');
        // Cancelled: what it took came back.
        $this->order($shirt, 7, 'cancelled', placed: '2026-12-01 09:00:00');

        $series = $this->stockSeries();

        $this->assertSame(['Shirt'], $series->pluck('name')->all());
        // 31 days, oldest first: 16 before the order ten days ago, 14 after
        // it, 10 from the day of the one three days ago.
        $this->assertSame(
            array_merge(array_fill(0, 20, 16), array_fill(0, 7, 14), array_fill(0, 4, 10)),
            $series->first()['data'],
        );
    }

    public function test_a_product_ordered_only_on_cancelled_orders_is_left_off(): void
    {
        $shirt = $this->product('Shirt', stock: 10);
        $mug = $this->product('Mug', stock: 5);

        $this->order($shirt, 1, 'pending', placed: '2026-12-05 09:00:00');
        $this->order($mug, 3, 'cancelled', placed: '2026-12-05 09:00:00');

        $this->assertSame(['Shirt'], $this->stockSeries()->pluck('name')->all());
    }

    private function stockSeries(): Collection
    {
        Sanctum::actingAs($this->user('admin', 'a@example.test'));

        return collect($this->get('/admin/dashboard')->assertOk()->viewData('stockSeries'));
    }

    private function product(string $name, int $stock): Product
    {
        return Product::create([
            'sku' => strtoupper($name) . '-1', 'name' => $name, 'price' => 100, 'stock' => $stock, 'unit' => 'pcs',
            'category_id' => $this->category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
        ]);
    }

    private function order(Product $product, int $quantity, string $status, string $placed, ?string $updated = null): void
    {
        $order = Order::forceCreate([
            'order_number' => 'ORDR-' . strtoupper(uniqid()),
            'user_id' => $this->customer->id,
            'status' => $status,
            'total_amount' => 100 * $quantity,
            'created_at' => $placed,
            'updated_at' => $updated ?? $placed,
        ]);

        OrderItem::create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'quantity' => $quantity,
            'price' => 100,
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
