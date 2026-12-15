<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The admin's Edit Product form saves the product's Bill of Materials. Its
 * rows used to go to the database unchecked: an unknown material failed at
 * the foreign key with a server error, after the product itself had already
 * changed, and a quantity below 0 was kept.
 */
class ProductBillOfMaterialsTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private RawMaterial $fabric;
    private RawMaterial $ink;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::create([
            'fullname' => 'Admin', 'email' => 'a@example.test', 'password' => 'password',
            'role' => 'admin', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]));

        $supplier = Supplier::create(['name' => 'Acme', 'email' => 'acme@example.test']);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);
        $this->product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 5, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
        ]);
        $this->fabric = RawMaterial::create([
            'name' => 'Fabric', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 10,
            'stock_quantity' => 50, 'low_stock_threshold' => 5, 'unit' => 'm',
        ]);
        $this->ink = RawMaterial::create([
            'name' => 'Ink', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 3,
            'stock_quantity' => 50, 'low_stock_threshold' => 5, 'unit' => 'ml',
        ]);
        $this->product->rawMaterials()->attach($this->fabric->raw_material_id, ['quantity_required' => 1.5]);
    }

    private function save(array $materials)
    {
        return $this->from('/admin/products')->put("/admin/products/{$this->product->product_id}", [
            'name' => 'Renamed', 'sku' => 'P-1', 'category_id' => $this->product->category_id,
            'price' => 120, 'stock' => 5, 'unit' => 'pcs', 'materials' => $materials,
        ]);
    }

    private function assertNothingChanged(): void
    {
        $this->assertSame('Shirt', $this->product->refresh()->name);
        $bom = $this->product->rawMaterials()->get();
        $this->assertCount(1, $bom);
        $this->assertEquals(1.5, $bom->first()->pivot->quantity_required);
    }

    public function test_an_unknown_or_deleted_material_is_refused_before_anything_saves(): void
    {
        $this->save([['raw_material_id' => 999999, 'quantity_required' => 2]])
            ->assertSessionHasErrors(['materials.0.raw_material_id' => 'Pick a material from the list for each Bill of Materials row.']);
        $this->assertNothingChanged();

        $this->ink->delete();
        $this->save([['raw_material_id' => $this->ink->raw_material_id, 'quantity_required' => 2]])
            ->assertSessionHasErrors('materials.0.raw_material_id');
        $this->assertNothingChanged();
    }

    public function test_a_quantity_must_be_more_than_zero(): void
    {
        foreach (['-3', '0', 'abc', ''] as $quantity) {
            $this->save([['raw_material_id' => $this->ink->raw_material_id, 'quantity_required' => $quantity]])
                ->assertSessionHasErrors(['materials.0.quantity_required' => 'Enter how much of each material one item uses, more than 0.']);
        }

        $this->assertNothingChanged();
    }

    public function test_good_rows_still_save(): void
    {
        $this->save([
            ['raw_material_id' => $this->fabric->raw_material_id, 'quantity_required' => '2.25'],
            ['raw_material_id' => $this->ink->raw_material_id, 'quantity_required' => '0.5', 'requires_design' => '1'],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $this->product->refresh()->name);
        $bom = $this->product->rawMaterials()->get()->keyBy('raw_material_id');
        $this->assertEquals(2.25, $bom[$this->fabric->raw_material_id]->pivot->quantity_required);
        $this->assertEquals(0.5, $bom[$this->ink->raw_material_id]->pivot->quantity_required);
        $this->assertTrue((bool) $bom[$this->ink->raw_material_id]->pivot->requires_design);
    }
}
