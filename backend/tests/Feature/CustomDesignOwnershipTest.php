<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomDesign;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The studio opens a saved design from the address bar
 * (/customer/customize?design_id=N). It used to open any number it was
 * given, so one customer could read another's artwork by counting. Only
 * the customer's own designs open now.
 */
class CustomDesignOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $email): User
    {
        return User::create([
            'fullname' => ucfirst(strtok($email, '@')), 'email' => $email, 'password' => null,
            'role' => 'customer', 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function design(User $owner): CustomDesign
    {
        $category = Category::create(['name' => 'Merchandise', 'description' => 'Test category']);
        $mug = Product::create([
            'sku' => 'MUG-001', 'name' => 'White Ceramic Mug 11oz', 'price' => 85, 'stock' => 10, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'is_customizable' => true,
            'low_stock_threshold' => 2,
        ]);

        return CustomDesign::create([
            'user_id' => $owner->id,
            'product_id' => $mug->product_id,
            'recipe' => ['base_style' => 'mug', 'note' => 'MARIA-PRIVATE-ARTWORK'],
        ]);
    }

    public function test_a_customer_opens_their_own_design(): void
    {
        $maria = $this->customer('maria@example.test');
        $design = $this->design($maria);

        $this->actingAs($maria)
            ->get(route('customer.customize.index', ['design_id' => $design->custom_design_id]))
            ->assertOk()
            ->assertSee('MARIA-PRIVATE-ARTWORK');
    }

    public function test_a_customer_cannot_open_someone_elses_design(): void
    {
        $design = $this->design($this->customer('maria@example.test'));

        $this->actingAs($this->customer('juan@example.test'))
            ->get(route('customer.customize.index', ['design_id' => $design->custom_design_id]))
            ->assertOk()
            ->assertDontSee('MARIA-PRIVATE-ARTWORK')
            ->assertDontSee("designId: '{$design->custom_design_id}'", false);
    }
}
