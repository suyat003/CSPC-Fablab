<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\CustomDesign;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Deleting a design from My Designs. An order line points at its design with
 * no foreign key, so deleting one an order used left the order without the
 * artwork staff make it from, the stock it reserved, and what its history
 * shows. A design on any order now stays. One only in the cart still goes.
 */
class DesignOnOrderDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'fullname' => 'Customer', 'email' => 'c@example.test', 'password' => 'password',
            'role' => 'customer', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);
        $this->product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 10, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 1,
            'is_customizable' => true,
        ]);

        Sanctum::actingAs($this->customer);
    }

    private function design(): CustomDesign
    {
        return CustomDesign::create([
            'user_id' => $this->customer->id, 'product_id' => $this->product->product_id,
            'recipe' => ['base_style' => 't-shirt', 'size' => 'large', 'elements' => []],
        ]);
    }

    public function test_a_design_on_an_order_stays(): void
    {
        $design = $this->design();
        $order = Order::create([
            'order_number' => 'ORDR-1', 'user_id' => $this->customer->id,
            'status' => 'cancelled', 'total_amount' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->order_id, 'product_id' => $this->product->product_id,
            'custom_design_id' => $design->custom_design_id, 'quantity' => 1, 'price' => 100,
        ]);

        $this->deleteJson("/customer/customize/{$design->custom_design_id}")
            ->assertStatus(409)
            ->assertJson(['success' => false])
            ->assertJsonPath('message', 'This design is on an order, so it stays in your collection. The shop needs it to make and show that order.');

        $this->assertNotNull(CustomDesign::find($design->custom_design_id));
    }

    public function test_a_design_only_in_the_cart_is_deleted_with_its_cart_line(): void
    {
        $design = $this->design();
        CartItem::create([
            'user_id' => $this->customer->id, 'product_id' => $this->product->product_id,
            'custom_design_id' => $design->custom_design_id, 'quantity' => 1, 'price' => 100,
        ]);

        $this->deleteJson("/customer/customize/{$design->custom_design_id}")
            ->assertOk()->assertJson(['success' => true]);

        $this->assertNull(CustomDesign::find($design->custom_design_id));
        $this->assertSame(0, CartItem::count());
    }
}
