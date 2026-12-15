<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomDesign;
use App\Models\CustomizationRate;
use App\Models\InkChannel;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InkEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The review's No ink switch: on, the order draws no ink at all, and
 * approving deducts none from the ink bottles. It starts on, as the client
 * asked; turned off, the ink is deducted by size, or measured if chosen.
 *
 * "No ink" means every bottle an ink channel is linked to, however the order
 * reaches it: the ink worked out from the print area, and ink in the
 * product's own bill of materials alike. Everything else is drawn as usual.
 */
class NoInkSwitchTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $shirt;
    private RawMaterial $fabric;
    /** @var array<string, RawMaterial> */
    private array $bottles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->customer = $this->user('customer', 'c@example.test');
        $supplier = Supplier::create(['name' => 'Supplier', 'email' => 's@example.test']);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);

        // 1000 cm² at Medium and 0.01 ml per cm², so by size cyan is
        // 30% × 1000 × 0.01 = 3 ml, and black 15% of it, 1.5 ml.
        $this->shirt = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 20, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
            'is_customizable' => true, 'print_area_cm2' => 1000,
        ]);

        foreach (array_keys(InkChannel::CHANNELS) as $channel) {
            $this->bottles[$channel] = RawMaterial::create([
                'name' => 'Ink (' . ucfirst($channel) . ')', 'supplier_id' => $supplier->supplier_id,
                'cost_per_unit' => 4.5, 'stock_quantity' => 100, 'low_stock_threshold' => 5, 'unit' => 'ml',
            ]);
            InkChannel::where('channel', $channel)->update([
                'raw_material_id' => $this->bottles[$channel]->raw_material_id, 'ml_per_cm2' => 0.01,
            ]);
        }

        // The shirt's own bill of materials: the blank's fabric, and a
        // half-millilitre of black it is printed with whatever the design.
        $this->fabric = RawMaterial::create([
            'name' => 'Fabric', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 10,
            'stock_quantity' => 100, 'low_stock_threshold' => 5, 'unit' => 'm',
        ]);
        $this->shirt->rawMaterials()->attach($this->fabric->raw_material_id, ['quantity_required' => 2]);
        $this->shirt->rawMaterials()->attach($this->bottles['black']->raw_material_id, ['quantity_required' => 0.5]);

        CustomizationRate::where('key', 'size_medium')->update(['print_area_factor' => 1]);
        CustomizationRate::flushCache();
        InkChannel::flushCache();
    }

    private function user(string $role, string $email): User
    {
        return User::firstOrCreate(['email' => $email], [
            'fullname' => ucfirst($role), 'password' => 'password',
            'role' => $role, 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
    }

    private function design(): CustomDesign
    {
        return CustomDesign::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->shirt->product_id,
            'recipe' => ['base_style' => 't-shirt', 'size' => 'medium', 'elements' => ['text' => [], 'shapes' => [], 'logos' => [['scale' => 1]]]],
            'ink_coverage' => ['cyan' => 0.5, 'magenta' => 0, 'yellow' => 0, 'black' => 0],
        ]);
    }

    private function order(?CustomDesign $design, ?Product $product = null): Order
    {
        $product ??= $this->shirt;
        $order = Order::create([
            'order_number' => 'ORDR-' . strtoupper(uniqid()), 'user_id' => $this->customer->id,
            'status' => 'pending', 'total_amount' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->order_id, 'product_id' => $product->product_id,
            'custom_design_id' => $design?->custom_design_id, 'quantity' => 1, 'price' => 100,
        ]);

        return $order;
    }

    private function review(Order $order, array $extra = [])
    {
        Sanctum::actingAs($this->user('admin', 'a@example.test'));

        return $this->from('/admin/orders')->post("/admin/orders/{$order->order_id}/review", ['status' => 'approved'] + $extra);
    }

    private function materials(Order $order, string $query = ''): array
    {
        Sanctum::actingAs($this->user('admin', 'a@example.test'));

        return $this->get("/admin/orders/{$order->order_id}/materials{$query}")->assertOk()->json();
    }

    private function stock(RawMaterial $material): float
    {
        return (float) $material->refresh()->stock_quantity;
    }

    public function test_a_review_that_sends_no_choice_deducts_no_ink(): void
    {
        $order = $this->order($this->design());

        $this->review($order)->assertSessionMissing('error');

        foreach ($this->bottles as $bottle) {
            $this->assertSame(100.0, $this->stock($bottle), $bottle->name);
        }
        $this->assertSame(98.0, $this->stock($this->fabric));
        $this->assertSame(InkEstimator::NONE, $order->refresh()->ink_basis);
    }

    public function test_turned_off_the_ink_is_deducted_by_size(): void
    {
        $order = $this->order($this->design());

        $this->review($order, ['ink_basis' => 'size'])->assertSessionMissing('error');

        $this->assertSame(97.0, $this->stock($this->bottles['cyan']));
        $this->assertSame(98.0, $this->stock($this->bottles['black']));    // 1.5 ml by size + the BOM's 0.5
        $this->assertSame(98.0, $this->stock($this->fabric));
    }

    public function test_with_no_ink_no_bottle_is_touched_and_the_rest_is_deducted(): void
    {
        $order = $this->order($this->design());

        $this->review($order, ['ink_basis' => 'none'])->assertSessionMissing('error');

        foreach ($this->bottles as $bottle) {
            $this->assertSame(100.0, $this->stock($bottle), $bottle->name);
        }
        $this->assertSame(0, RawMaterialMovement::whereIn('raw_material_id', InkChannel::bottles())->count());
        // The blank still comes off the shelf.
        $this->assertSame(98.0, $this->stock($this->fabric));
        $this->assertSame('approved', $order->refresh()->status);
        $this->assertSame(InkEstimator::NONE, $order->ink_basis);
    }

    public function test_the_panel_opens_without_the_ink_but_keeps_the_switch(): void
    {
        $order = $this->order($this->design());

        $data = $this->materials($order);
        // Still has ink to leave out, so the switch stays to be turned off.
        $this->assertSame(['basis' => 'none', 'applies' => true, 'has_ink' => true], $data['ink']);
        $this->assertSame([$this->fabric->raw_material_id], array_column($data['lines'], 'id'));
        $this->assertSame([], $data['shortages']);

        $size = $this->materials($order, '?ink=size');
        $this->assertSame(['basis' => 'size', 'applies' => true, 'has_ink' => true], $size['ink']);
        $this->assertCount(5, $size['lines']);                              // four inks and the fabric
    }

    public function test_ink_from_a_bill_of_materials_alone_is_left_out_too(): void
    {
        // A product with no print area: nothing is worked out from a print,
        // so there is no by size or measured choice, but its bill of
        // materials still draws the black.
        $mug = Product::create([
            'sku' => 'P-2', 'name' => 'Mug', 'price' => 100, 'stock' => 20, 'unit' => 'pcs',
            'category_id' => $this->shirt->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
        ]);
        $mug->rawMaterials()->attach($this->bottles['black']->raw_material_id, ['quantity_required' => 1]);
        $order = $this->order(null, $mug);

        // The ink was all it drew.
        $data = $this->materials($order);
        $this->assertSame(['basis' => 'none', 'applies' => false, 'has_ink' => true], $data['ink']);
        $this->assertSame([], $data['lines']);
        $this->assertCount(1, $this->materials($order, '?ink=size')['lines']);

        $this->review($order)->assertSessionMissing('error');
        $this->assertSame(100.0, $this->stock($this->bottles['black']));

        // Turned off, the panel sends by size, which leaves the bill of
        // materials' ink as it is.
        $other = $this->order(null, $mug);
        $this->review($other, ['ink_basis' => 'size'])->assertSessionMissing('error');
        $this->assertSame(99.0, $this->stock($this->bottles['black']));
    }

    public function test_an_order_with_no_ink_has_nothing_to_switch_off(): void
    {
        $plain = Product::create([
            'sku' => 'P-3', 'name' => 'Tote', 'price' => 100, 'stock' => 20, 'unit' => 'pcs',
            'category_id' => $this->shirt->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
        ]);
        $plain->rawMaterials()->attach($this->fabric->raw_material_id, ['quantity_required' => 1]);
        $order = $this->order(null, $plain);

        $this->assertSame(['basis' => 'none', 'applies' => false, 'has_ink' => false], $this->materials($order)['ink']);

        // Approved as "none" like every review that leaves the ink alone,
        // but it never had ink, so the panel has nothing to say about it.
        $this->review($order)->assertSessionMissing('error');
        Sanctum::actingAs($this->user('staff', 'st@example.test'));
        $note = $this->get("/staff/orders/{$order->order_id}/materials")->assertOk()->json('note');
        $this->assertStringNotContainsString('No ink', $note);
    }

    public function test_an_empty_bottle_does_not_hold_up_an_order_with_no_ink(): void
    {
        $this->bottles['cyan']->update(['stock_quantity' => 0]);
        $order = $this->order($this->design());

        $this->review($order, ['ink_basis' => 'size'])->assertSessionHas('error');
        $this->assertSame('pending', $order->refresh()->status);

        $this->review($order)->assertSessionMissing('error');
        $this->assertSame('approved', $order->refresh()->status);
    }

    public function test_a_quantity_posted_for_a_bottle_cannot_bring_the_ink_back(): void
    {
        $order = $this->order($this->design());

        $this->review($order, [
            'ink_basis' => 'none',
            'material_quantities' => [$this->bottles['cyan']->raw_material_id => 5],
        ])->assertSessionMissing('error');

        $this->assertSame(100.0, $this->stock($this->bottles['cyan']));
    }

    public function test_once_approved_the_panel_says_why_there_is_no_ink(): void
    {
        $order = $this->order($this->design());
        $this->review($order, ['ink_basis' => 'none']);

        Sanctum::actingAs($this->user('staff', 'st@example.test'));
        $data = $this->get("/staff/orders/{$order->order_id}/materials")->assertOk()->json();

        $this->assertSame('consume', $data['stage']);
        $this->assertSame(['Fabric'], array_column($data['lines'], 'name'));
        $this->assertStringEndsWith('No ink was deducted: the review had No ink switched on.', $data['note']);
    }

    public function test_a_way_the_review_does_not_know_is_refused(): void
    {
        $order = $this->order($this->design());

        $this->review($order, ['ink_basis' => 'zero'])->assertSessionHasErrors('ink_basis');

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertSame(100.0, $this->stock($this->fabric));
    }
}
