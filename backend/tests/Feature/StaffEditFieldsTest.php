<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Texture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Staff edit products and textures, but only the fields their forms show.
 * The update used to save everything else in the request too, so a request
 * made by hand could change the image path, the department, the print area
 * or the unit counters, none of which the staff screens check.
 */
class StaffEditFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::create([
            'fullname' => 'Staff', 'email' => 'staff@example.test', 'password' => 'password',
            'role' => 'staff', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]));
    }

    public function test_a_staff_product_edit_saves_only_the_form_fields(): void
    {
        $category = Category::create(['name' => 'Apparel', 'description' => 'x']);
        $product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 3, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
            'image' => 'products/shirt.jpg', 'print_area_cm2' => 2400, 'units_damaged' => 0,
        ]);

        $this->put(route('staff.products.update', $product->product_id), [
            'name' => 'Shirt, renamed', 'sku' => 'P-1', 'category_id' => $category->category_id,
            'price' => 120, 'stock' => 3, 'unit' => 'pcs', 'status' => 'active',
            // Not on the staff form:
            'image' => 'https://elsewhere.example/x.png',
            'department' => 'not-a-department',
            'print_area_cm2' => 1,
            'units_damaged' => 99,
        ])->assertRedirect(route('staff.products.index'));

        $product->refresh();
        $this->assertSame('Shirt, renamed', $product->name);
        $this->assertEquals(120, $product->price);
        $this->assertSame('products/shirt.jpg', $product->image);
        $this->assertNull($product->department);
        $this->assertEquals(2400, $product->print_area_cm2);
        $this->assertEquals(0, $product->units_damaged);
    }

    public function test_a_staff_texture_edit_saves_only_the_form_fields(): void
    {
        $supplier = Supplier::create(['name' => 'Acme', 'email' => 'acme@example.test']);
        $texture = Texture::create([
            'name' => 'Weave', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 5,
            'stock_quantity' => 4, 'low_stock_threshold' => 1, 'unit' => 'pcs',
            'price_modifier' => 0, 'image_path' => 'textures/weave.png', 'units_damaged' => 0,
        ]);

        $this->put(route('staff.textures.update', $texture->texture_id), [
            'name' => 'Weave, renamed', 'supplier_id' => $supplier->supplier_id,
            'cost_per_unit' => 6, 'stock_quantity' => 4, 'low_stock_threshold' => 1, 'price_modifier' => 0,
            // Not on the staff form:
            'image_path' => 'https://elsewhere.example/x.png',
            'department' => 'not-a-department',
            'units_damaged' => 99,
        ])->assertRedirect(route('staff.textures.index'));

        $texture->refresh();
        $this->assertSame('Weave, renamed', $texture->name);
        $this->assertEquals(6, $texture->cost_per_unit);
        $this->assertSame('textures/weave.png', $texture->image_path);
        $this->assertNull($texture->department);
        $this->assertEquals(0, $texture->units_damaged);
    }
}
