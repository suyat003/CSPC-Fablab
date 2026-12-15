<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Texture;
use App\Models\User;
use App\Notifications\PurchaseOrderOverdue;
use App\Notifications\PurchaseOrderStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * ICTU #6: a purchase order can arrive in parts. Each delivery records how
 * much of each line came, the unit price paid (which becomes the item's
 * current cost) and a note. The PO is Partially Delivered until every line is
 * in, or until it is closed short because the rest isn't coming.
 */
class PurchaseOrderDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private Supplier $supplier;
    private Product $product;
    private RawMaterial $material;
    private Texture $texture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::create([
            'fullname' => 'Staff', 'email' => 's@example.test', 'password' => 'password',
            'role' => 'staff', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
        $this->supplier = Supplier::create(['name' => 'Acme', 'email' => 'acme@example.test']);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);
        $this->product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 5, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 10,
        ]);
        $this->product->suppliers()->attach($this->supplier->supplier_id, ['cost' => 20, 'is_default' => true]);
        $this->material = RawMaterial::create([
            'name' => 'Fabric', 'supplier_id' => $this->supplier->supplier_id, 'cost_per_unit' => 10,
            'stock_quantity' => 20, 'low_stock_threshold' => 50, 'unit' => 'm',
        ]);
        $this->texture = Texture::create([
            'name' => 'Weave', 'supplier_id' => $this->supplier->supplier_id, 'cost_per_unit' => 5,
            'stock_quantity' => 2, 'low_stock_threshold' => 10, 'unit' => 'pcs', 'price_modifier' => 0,
        ]);
    }

    /** 10 shirts at ₱20, 100 m of fabric at ₱10, 25 weaves at ₱5: ₱1,325. */
    private function purchaseOrder(string $status = 'confirmed'): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'po_number' => 'PO-TEST-' . strtoupper(uniqid()), 'supplier_id' => $this->supplier->supplier_id,
            'status' => $status, 'total_cost' => 1325, 'created_by' => $this->staff->id,
            'expected_delivery_date' => now()->addDays(3)->toDateString(),
        ]);

        foreach ([
            ['product_id' => $this->product->product_id, 'quantity' => 10, 'cost' => 20],
            ['raw_material_id' => $this->material->raw_material_id, 'quantity' => 100, 'cost' => 10],
            ['texture_id' => $this->texture->texture_id, 'quantity' => 25, 'cost' => 5],
        ] as $line) {
            PurchaseOrderItem::create(['purchase_order_id' => $po->purchase_order_id] + $line);
        }

        return $po->load('items');
    }

    /** The line id for the product, the material or the texture. */
    private function line(PurchaseOrder $po, string $column): int
    {
        return $po->items->first(fn ($item) => $item->{$column} !== null)->purchase_order_item_id;
    }

    /**
     * @param  array<string, array{0: float|int, 1?: float|int}>  $came  column => [quantity, unit price]
     */
    private function receive(PurchaseOrder $po, array $came, ?string $note = null, string $role = 'staff')
    {
        $lines = [];

        foreach ($came as $column => $values) {
            $lines[$this->line($po, $column)] = ['quantity' => $values[0], 'unit_cost' => $values[1] ?? null];
        }

        return $this->from("/{$role}/purchase/{$po->purchase_order_id}")
            ->post("/{$role}/purchase/{$po->purchase_order_id}/deliveries", ['lines' => $lines, 'note' => $note]);
    }

    public function test_a_partial_delivery_restocks_what_came_and_waits_for_the_rest(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);

        $this->receive($po, ['product_id' => [4], 'raw_material_id' => [60.5]], '3 rolls short, rest next week')
            ->assertRedirect("/staff/purchase/{$po->purchase_order_id}")
            ->assertSessionHas('success');

        $po->refresh();
        $this->assertSame('partially_delivered', $po->status);
        $this->assertEquals(9, $this->product->refresh()->stock);               // 5 + 4
        $this->assertEquals(80.5, $this->material->refresh()->stock_quantity);  // 20 + 60.5
        $this->assertEquals(2, $this->texture->refresh()->stock_quantity);      // nothing came

        $delivery = $po->deliveries()->with('items')->sole();
        $this->assertSame('3 rolls short, rest next week', $delivery->note);
        $this->assertSame($this->staff->id, $delivery->received_by);
        $this->assertCount(2, $delivery->items);

        $remaining = $po->items->mapWithKeys(fn ($item) => [$item->purchase_order_item_id => $po->remainingOf($item)]);
        $this->assertEquals(6, $remaining[$this->line($po, 'product_id')]);
        $this->assertEquals(39.5, $remaining[$this->line($po, 'raw_material_id')]);
        $this->assertEquals(25, $remaining[$this->line($po, 'texture_id')]);
    }

    public function test_the_last_delivery_completes_it(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);

        $this->receive($po, ['product_id' => [4], 'raw_material_id' => [60]]);
        $this->receive($po->refresh()->load('items'), ['product_id' => [6], 'raw_material_id' => [40], 'texture_id' => [25]])
            ->assertSessionHas('success', "Delivery received. Everything on {$po->po_number} is in.");

        $this->assertSame('delivered', $po->refresh()->status);
        $this->assertEquals(15, $this->product->refresh()->stock);
        $this->assertEquals(120, $this->material->refresh()->stock_quantity);
        $this->assertEquals(27, $this->texture->refresh()->stock_quantity);
        $this->assertEquals(1325, $po->total_cost);
        $this->assertCount(2, $po->deliveries);
    }

    /**
     * ICTU: "dapat daw na eedit yung current price". The price paid on a
     * delivery is the item's current cost from then on, and the line's price
     * for whatever is still to come.
     */
    public function test_the_price_paid_becomes_the_current_cost(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);

        $this->receive($po, ['product_id' => [10, 22], 'raw_material_id' => [50, 12]]);

        $this->assertEquals(12, $this->material->refresh()->cost_per_unit);
        // This supplier's cost for the shirt, not the shop's selling price.
        $this->assertEquals(22, $this->product->suppliers()->first()->pivot->cost);
        $this->assertEquals(100, $this->product->refresh()->price);
        $this->assertEquals(5, $this->texture->refresh()->cost_per_unit);

        $po->refresh()->load('items');
        $this->assertEquals(12, $po->items->firstWhere('raw_material_id', $this->material->raw_material_id)->cost);
        // 10 shirts at 22, 50 m at 12 in, 50 m at 12 to come, 25 weaves at 5.
        $this->assertEquals(220 + 600 + 600 + 125, $po->total_cost);
    }

    public function test_a_blank_price_keeps_the_line_price(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);

        $this->receive($po, ['raw_material_id' => [10]]);

        $this->assertEquals(10, $po->deliveries()->sole()->items()->sole()->unit_cost);
        $this->assertEquals(10, $this->material->refresh()->cost_per_unit);
    }

    public function test_it_refuses_more_than_is_still_to_come_or_part_of_a_shirt(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);

        $this->receive($po, ['product_id' => [11]])
            ->assertSessionHasErrors(['lines.' . $this->line($po, 'product_id') . '.quantity' => 'Only 10 pcs of Shirt is still to come.']);

        $this->receive($po, ['product_id' => [2.5]])
            ->assertSessionHasErrors(['lines.' . $this->line($po, 'product_id') . '.quantity' => 'Shirt is counted in whole units.']);

        $this->receive($po, ['product_id' => [0], 'raw_material_id' => [0]])
            ->assertSessionHasErrors(['lines' => 'Enter how much arrived of at least one item.']);

        $this->assertSame('confirmed', $po->refresh()->status);
        $this->assertEquals(5, $this->product->refresh()->stock);
        $this->assertCount(0, $po->deliveries);
    }

    public function test_only_a_po_waiting_on_the_supplier_takes_a_delivery(): void
    {
        Sanctum::actingAs($this->staff);

        foreach (['draft', 'cancelled', 'delivered'] as $status) {
            $po = $this->purchaseOrder($status);

            $this->receive($po, ['product_id' => [1]])->assertSessionHas('error');
            $this->assertCount(0, $po->deliveries);
        }

        $this->assertEquals(5, $this->product->refresh()->stock);
    }

    public function test_closing_short_finishes_it_with_what_arrived(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);
        $this->receive($po, ['product_id' => [4], 'raw_material_id' => [100]]);
        Notification::fake();

        $this->from("/staff/purchase/{$po->purchase_order_id}")
            ->post("/staff/purchase/{$po->purchase_order_id}/close", ['note' => 'Supplier ran out of the weave.'])
            ->assertSessionHas('success');

        $po->refresh();
        $this->assertSame('delivered', $po->status);
        $this->assertSame('Supplier ran out of the weave.', $po->closed_note);
        $this->assertTrue($po->wasClosedShort());
        // Only what came: 4 shirts at 20 and 100 m at 10.
        $this->assertEquals(80 + 1000, $po->total_cost);
        // Closing moves no stock.
        $this->assertEquals(9, $this->product->refresh()->stock);
        Notification::assertSentTo($this->staff, PurchaseOrderStatusChanged::class);
    }

    public function test_only_a_partially_delivered_po_can_be_closed_short(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);

        $this->from("/staff/purchase/{$po->purchase_order_id}")
            ->post("/staff/purchase/{$po->purchase_order_id}/close")
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $po->refresh()->status);
    }

    public function test_marking_delivered_receives_the_rest_in_one_delivery(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);
        $this->receive($po, ['product_id' => [4]]);

        $this->put("/staff/purchase/{$po->purchase_order_id}/status", ['status' => 'delivered']);

        $this->assertSame('delivered', $po->refresh()->status);
        $this->assertEquals(15, $this->product->refresh()->stock);
        $this->assertEquals(120, $this->material->refresh()->stock_quantity);
        $rest = $po->deliveries()->with('items')->get()->last();
        $this->assertEquals(6, $rest->items->firstWhere('purchase_order_item_id', $this->line($po, 'product_id'))->quantity);
    }

    public function test_moving_back_before_delivery_takes_every_delivery_back(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);
        $this->receive($po, ['product_id' => [4], 'raw_material_id' => [30.5]]);
        $this->receive($po->refresh()->load('items'), ['product_id' => [2]]);

        $this->put("/staff/purchase/{$po->purchase_order_id}/status", ['status' => 'confirmed']);

        $this->assertSame('confirmed', $po->refresh()->status);
        $this->assertEquals(5, $this->product->refresh()->stock);
        $this->assertEquals(20, $this->material->refresh()->stock_quantity);
        $this->assertCount(0, $po->deliveries);
        $this->assertEquals(1325, $po->total_cost);
    }

    public function test_a_cancelled_po_stays_cancelled(): void
    {
        $po = $this->purchaseOrder('cancelled');
        Sanctum::actingAs($this->staff);

        // A page left open from before the cancel, or a request made by hand.
        foreach (['delivered', 'sent', 'confirmed', 'draft'] as $status) {
            $this->from("/staff/purchase/{$po->purchase_order_id}")
                ->put("/staff/purchase/{$po->purchase_order_id}/status", ['status' => $status])
                ->assertSessionHas('error');
        }

        $this->assertSame('cancelled', $po->refresh()->status);
        $this->assertEquals(5, $this->product->refresh()->stock, 'Nothing went on the shelf.');
        $this->assertEquals(20, $this->material->refresh()->stock_quantity);
        $this->assertCount(0, $po->deliveries);
    }

    public function test_a_draft_cannot_be_marked_delivered(): void
    {
        $po = $this->purchaseOrder('draft');
        Sanctum::actingAs(User::create([
            'fullname' => 'Admin', 'email' => 'a@example.test', 'password' => 'password',
            'role' => 'admin', 'contact_number' => '09123456780', 'phone_verified' => true,
        ]));

        $this->from("/admin/purchase/{$po->purchase_order_id}")
            ->put("/admin/purchase/{$po->purchase_order_id}/status", ['status' => 'delivered'])
            ->assertSessionHas('error');

        $this->assertSame('draft', $po->refresh()->status);
        $this->assertEquals(5, $this->product->refresh()->stock);

        // The moves the page offers still work.
        $this->put("/admin/purchase/{$po->purchase_order_id}/status", ['status' => 'sent']);
        $this->assertSame('sent', $po->refresh()->status);
    }

    /** Delivered before deliveries were recorded: it came in whole. */
    public function test_an_older_delivered_po_counts_as_received_in_full(): void
    {
        $po = $this->purchaseOrder('delivered');
        Sanctum::actingAs($this->staff);

        $this->assertTrue($po->isFullyReceived());
        $this->assertFalse($po->wasClosedShort());

        $this->put("/staff/purchase/{$po->purchase_order_id}/status", ['status' => 'cancelled']);

        // Its full quantities come back off, as before.
        $this->assertEquals(-5, $this->product->refresh()->stock);
        $this->assertEquals(-80, $this->material->refresh()->stock_quantity);
    }

    public function test_a_partially_delivered_po_can_still_go_overdue(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);
        $this->receive($po, ['product_id' => [4]]);
        $po->refresh()->update(['expected_delivery_date' => now()->subDay()->toDateString()]);
        Notification::fake();

        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        Notification::assertSentTo($this->staff, PurchaseOrderOverdue::class);
    }

    public function test_the_team_hears_it_is_partially_delivered(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);
        Notification::fake();

        $this->receive($po, ['product_id' => [4]]);

        Notification::assertSentTo($this->staff, PurchaseOrderStatusChanged::class,
            fn ($n) => $n->toArray($this->staff)['body'] === 'Acme — status changed to Partially Delivered.');
    }

    public function test_the_po_page_follows_the_deliveries(): void
    {
        $po = $this->purchaseOrder();
        Sanctum::actingAs($this->staff);
        $page = "/staff/purchase/{$po->purchase_order_id}";

        // Waiting: Receive Delivery replaces Mark as Delivered.
        $this->get($page)->assertOk()
            ->assertSee('data-bs-target="#receiveDeliveryModal"', false)
            ->assertSee('id="receiveDeliveryModal"', false)
            ->assertDontSee('Mark as Delivered')
            ->assertSee('Nothing has arrived yet.')
            ->assertSee('data-bs-target="#cancelPOModal"', false);

        $this->receive($po, ['product_id' => [4]], '3 rolls short, rest next week');

        // Part of it in: what came, what's to come, the note, and Close.
        $this->get($page)->assertOk()
            ->assertSee('Partially Delivered')
            ->assertSee('6 to come')
            ->assertSee('3 rolls short, rest next week')
            ->assertSee('data-bs-target="#closePOModal"', false)
            ->assertSee('id="closePOModal"', false)
            ->assertDontSee('data-bs-target="#cancelPOModal"', false);

        $this->post("{$page}/close", ['note' => 'Supplier ran out.']);

        // Closed: what never came, and why.
        $this->get($page)->assertOk()
            ->assertSee('Closed short:')
            ->assertSee('Supplier ran out.')
            ->assertSee('25 short')
            ->assertDontSee('data-bs-target="#receiveDeliveryModal"', false);
    }

    public function test_admins_receive_deliveries_too(): void
    {
        $admin = User::create([
            'fullname' => 'Admin', 'email' => 'a@example.test', 'password' => 'password',
            'role' => 'admin', 'contact_number' => '09111111111', 'phone_verified' => true,
        ]);
        $po = $this->purchaseOrder();
        Sanctum::actingAs($admin);

        $this->receive($po, ['texture_id' => [5]], null, 'admin')->assertSessionHas('success');

        $this->assertEquals(7, $this->texture->refresh()->stock_quantity);
        $this->assertSame($admin->id, $po->deliveries()->sole()->received_by);
    }
}
