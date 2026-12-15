<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomDesign;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The 3D studio's Save and Add to Cart post a product and a design recipe
 * (JSON). A post without a product, with a product that's gone, or with a
 * recipe that isn't readable JSON used to end in a server error. Now the
 * studio gets a message it can show.
 */
class StudioSaveInputTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::create([
            'fullname' => 'Customer', 'email' => 'c@example.test', 'password' => 'password',
            'role' => 'customer', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]));
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);
        $this->product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 20, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
            'is_customizable' => true, 'print_area_cm2' => 2400,
        ]);
    }

    private function recipe(): string
    {
        return json_encode(['base_style' => 't-shirt', 'size' => 'large', 'elements' => []]);
    }

    public function test_saving_without_a_product_says_to_pick_one(): void
    {
        foreach ([null, '', 'abc', ['1'], 999999] as $productId) {
            $this->postJson(route('customer.customize.save'), [
                'product_id' => $productId,
                'custom_recipe' => $this->recipe(),
            ])->assertStatus(400)->assertJson([
                'success' => false,
                'message' => 'Pick a base product before saving your design.',
            ]);
        }

        $this->assertSame(0, CustomDesign::count());
    }

    public function test_saving_an_unreadable_recipe_says_so(): void
    {
        foreach (['{"base_style": "t-sh', '42', '"text"'] as $recipe) {
            $this->postJson(route('customer.customize.save'), [
                'product_id' => $this->product->product_id,
                'custom_recipe' => $recipe,
            ])->assertStatus(400)->assertJson(['success' => false])
                ->assertJsonPath('message', 'The design data could not be read. Reload the studio and try again.');
        }

        $this->assertSame(0, CustomDesign::count());
    }

    public function test_a_good_save_still_works_and_an_odd_design_id_starts_a_new_design(): void
    {
        $this->postJson(route('customer.customize.save'), [
            'product_id' => (string) $this->product->product_id,
            'design_id' => ['7'],
            'custom_recipe' => $this->recipe(),
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame($this->product->product_id, CustomDesign::sole()->product_id);
    }

    public function test_adding_an_unreadable_recipe_to_the_cart_says_so(): void
    {
        $this->postJson(route('customer.cart.add'), [
            'product_id' => $this->product->product_id,
            'custom_recipe' => '{"base_style": "t-sh',
        ])->assertStatus(422)->assertJson([
            'success' => false,
            'message' => 'The design data could not be read. Reload the studio and try again.',
        ]);

        $this->assertSame(0, CustomDesign::count());
    }
}
