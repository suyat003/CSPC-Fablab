<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The customer sidebar's My Orders badge counts the customer's orders still
 * under way, from review to handover. That takes in every one waiting on
 * them: to check out, pay at PAXS, enter the PR number or collect it. The
 * card under it shows the newest of them and says what to do.
 */
class CustomerSidebarTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->customer('c@example.test');

        $category = Category::create(['name' => 'Cat', 'description' => 'x']);
        $this->product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 10, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 1,
        ]);
    }

    public function test_the_badge_counts_every_order_still_under_way(): void
    {
        foreach (Order::STATUSES as $status) {
            $this->order($status);
        }

        // Another customer's order is not theirs to count.
        $this->order('pending', $this->customer('other@example.test'));

        // Ten statuses, less completed and cancelled.
        $this->sidebar()->assertSee('sidebar-badge ms-auto">8</span>', false);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('waitingOnTheCustomer')]
    public function test_an_order_waiting_on_the_customer_counts_and_says_what_to_do(string $status, string $method, string $label): void
    {
        $this->order($status, method: $method);

        $this->sidebar()
            ->assertSee('sidebar-badge ms-auto">1</span>', false)
            ->assertSee($label);
    }

    public static function waitingOnTheCustomer(): array
    {
        return [
            'to check out' => ['price_set', Order::METHOD_CASH, 'Ready for checkout'],
            'to pay at PAXS' => ['approved', Order::METHOD_CASH, 'Pay at PAXS'],
            'to enter the PR number' => ['awaiting_pr', Order::METHOD_PR, 'Enter your PR number'],
            'to collect' => ['ready_for_pickup', Order::METHOD_CASH, 'Ready for pickup'],
        ];
    }

    public function test_finished_orders_are_not_counted(): void
    {
        $this->order('completed');
        $this->order('cancelled');

        $this->sidebar()
            ->assertDontSee('sidebar-badge ms-auto">', false)
            ->assertSee('Bring your idea to life');
    }

    /** The cart page, which carries the sidebar and lists no orders of its own. */
    private function sidebar(): \Illuminate\Testing\TestResponse
    {
        Sanctum::actingAs($this->customer);

        return $this->get(route('customer.cart.index'))->assertOk();
    }

    private function order(string $status, ?User $owner = null, string $method = Order::METHOD_CASH): Order
    {
        $order = Order::create([
            'order_number' => 'ORDR-' . strtoupper(uniqid()),
            'user_id' => ($owner ?? $this->customer)->id,
            'status' => $status,
            'payment_method' => $method,
            'total_amount' => 100,
        ]);

        OrderItem::create([
            'order_id' => $order->order_id, 'product_id' => $this->product->product_id,
            'quantity' => 1, 'price' => 100,
        ]);

        return $order;
    }

    private function customer(string $email): User
    {
        return User::create([
            'fullname' => 'Customer', 'email' => $email, 'password' => 'password',
            'role' => 'customer', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
    }
}
