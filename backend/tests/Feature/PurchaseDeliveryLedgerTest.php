<?php

namespace Tests\Feature;

use App\Enums\StockMovementReason;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Raw material stock moves only through RawMaterialStockService, which writes
 * a ledger row (the Usage Log) for each move. Purchase order deliveries used
 * to add to stock_quantity directly, so the log never showed them and its
 * "stock after" figures jumped. A delivery is now a Received row, and moving
 * the order back writes a Reversal.
 */
class PurchaseDeliveryLedgerTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private RawMaterial $material;
    private PurchaseOrder $po;
    private PurchaseOrderItem $line;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::create([
            'fullname' => 'Staff', 'email' => 's@example.test', 'password' => 'password',
            'role' => 'staff', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
        $supplier = Supplier::create(['name' => 'Acme', 'email' => 'acme@example.test']);
        $this->material = RawMaterial::create([
            'name' => 'Fabric', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 10,
            'stock_quantity' => 20, 'low_stock_threshold' => 50, 'unit' => 'm',
        ]);
        $this->po = PurchaseOrder::create([
            'po_number' => 'PO-LEDGER-1', 'supplier_id' => $supplier->supplier_id,
            'status' => 'confirmed', 'total_cost' => 1000, 'created_by' => $this->staff->id,
            'expected_delivery_date' => now()->addDays(3)->toDateString(),
        ]);
        $this->line = PurchaseOrderItem::create([
            'purchase_order_id' => $this->po->purchase_order_id,
            'raw_material_id' => $this->material->raw_material_id, 'quantity' => 100, 'cost' => 10,
        ]);

        Sanctum::actingAs($this->staff);
    }

    private function receive(float $quantity): void
    {
        $this->from("/staff/purchase/{$this->po->purchase_order_id}")
            ->post("/staff/purchase/{$this->po->purchase_order_id}/deliveries", [
                'lines' => [$this->line->purchase_order_item_id => ['quantity' => $quantity]],
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_a_delivery_is_a_received_row_in_the_usage_log(): void
    {
        $this->receive(30.5);

        $row = RawMaterialMovement::sole();
        $this->assertSame(StockMovementReason::Received, $row->reason);
        $this->assertEquals(30.5, $row->quantity);
        $this->assertEquals(30.5, $row->stock_delta);
        $this->assertEquals(50.5, $row->stock_after);
        $this->assertSame($this->staff->id, $row->user_id);
        $this->assertSame('Delivery on PO-LEDGER-1', $row->note);
        $this->assertEquals(50.5, $this->material->refresh()->stock_quantity);

        // The Usage Log can narrow to deliveries.
        $this->get('/staff/raw-materials?tab=log&log_reason=received')
            ->assertOk()
            ->assertSee('Delivery on PO-LEDGER-1');
    }

    public function test_a_delivery_comes_off_only_by_moving_the_order_back(): void
    {
        $this->receive(30.5);
        $row = RawMaterialMovement::sole();

        // Not from the Usage Log: the PO would still say it came.
        $this->assertFalse($row->isReversible());
        $this->post("/staff/raw-material-movements/{$row->movement_id}/reverse")
            ->assertSessionHas('error');
        $this->assertEquals(50.5, $this->material->refresh()->stock_quantity);
        $this->assertSame(1, RawMaterialMovement::count());

        $this->put("/staff/purchase/{$this->po->purchase_order_id}/status", ['status' => 'confirmed']);

        $this->assertSame('confirmed', $this->po->refresh()->status);
        $this->assertEquals(20, $this->material->refresh()->stock_quantity);

        $back = RawMaterialMovement::latest('movement_id')->first();
        $this->assertSame(StockMovementReason::Reversal, $back->reason);
        $this->assertEquals(-30.5, $back->stock_delta);
        $this->assertEquals(20, $back->stock_after);
        $this->assertSame($this->staff->id, $back->user_id);
        $this->assertSame('PO-LEDGER-1 is now Confirmed, so what came in on it came off.', $back->note);
    }

    public function test_marking_delivered_writes_the_rest_as_one_row(): void
    {
        $this->receive(30);

        $this->put("/staff/purchase/{$this->po->purchase_order_id}/status", ['status' => 'delivered']);

        $this->assertSame('delivered', $this->po->refresh()->status);
        $this->assertEquals(
            [30.0, 70.0],
            RawMaterialMovement::orderBy('movement_id')->pluck('stock_delta')->map(fn ($d) => (float) $d)->all(),
        );
        $this->assertEquals(120, $this->material->refresh()->stock_quantity);
    }
}
