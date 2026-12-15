<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Texture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Create PO from Stock Monitoring opens the purchase form with a line for
 * each low item from that supplier. An item exactly at its low-stock line is
 * on the watchlist too, but its quantity came out as 0 and it got no line.
 */
class PurchaseOrderPrefillTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return ['admin' => ['admin'], 'staff' => ['staff']];
    }

    #[DataProvider('roles')]
    public function test_every_low_item_gets_a_line(string $role): void
    {
        Sanctum::actingAs(User::create([
            'fullname' => 'User', 'email' => "{$role}@example.test", 'password' => 'password',
            'role' => $role, 'contact_number' => '09123456789', 'phone_verified' => true,
        ]));

        $supplier = Supplier::create(['name' => 'Acme', 'email' => 'acme@example.test']);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);

        $atLine = Product::create([
            'sku' => 'P-1', 'name' => 'At the line', 'price' => 100, 'stock' => 10, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 10,
        ]);
        $atLine->suppliers()->attach($supplier->supplier_id, ['cost' => 20, 'is_default' => true]);

        $below = Product::create([
            'sku' => 'P-2', 'name' => 'Below the line', 'price' => 100, 'stock' => 4, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 10,
        ]);
        $below->suppliers()->attach($supplier->supplier_id, ['cost' => 20, 'is_default' => true]);

        RawMaterial::create([
            'name' => 'Fabric', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 10,
            'stock_quantity' => 50, 'low_stock_threshold' => 50, 'unit' => 'm',
        ]);
        Texture::create([
            'name' => 'Weave', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 5,
            'stock_quantity' => 0, 'low_stock_threshold' => 0, 'unit' => 'pcs', 'price_modifier' => 0,
        ]);

        $this->get("/{$role}/purchase?supplier_id={$supplier->supplier_id}")
            ->assertOk()
            ->assertViewHas('prefillItems', function (array $lines) {
                $quantities = collect($lines)->mapWithKeys(fn ($line) => [$line['name'] => $line['quantity']]);

                return $quantities->count() === 4
                    && $quantities['At the line'] == 1
                    && $quantities['Below the line'] == 6
                    && $quantities['Fabric'] == 1
                    && $quantities['Weave'] == 1;
            });
    }
}
