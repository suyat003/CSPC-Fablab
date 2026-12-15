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
use App\Models\Supplier;
use App\Models\User;
use App\Services\InkEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * ICTU #5: the FabLab goes by the print's size, not by how much ink the
 * artwork takes. So once the reviewer turns No ink off (a review starts
 * with no ink, NoInkSwitchTest), the ink is worked out by size unless they
 * switch to measured: each ink is taken to cover its set share of the print
 * area (Customization Pricing), times that area at the ordered size, times
 * the ink's rate. The order records which.
 */
class InkBySizeTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $shirt;
    /** @var array<string, RawMaterial> */
    private array $bottles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->customer = $this->user('customer', 'c@example.test');
        $supplier = Supplier::create(['name' => 'Supplier', 'email' => 's@example.test']);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);

        // 1000 cm² at Medium, 1.5× at Large, 0.01 ml per cm² of solid colour.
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

        CustomizationRate::where('key', 'size_medium')->update(['print_area_factor' => 1]);
        CustomizationRate::where('key', 'size_large')->update(['print_area_factor' => 1.5]);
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

    /** A design whose artwork was measured at this coverage. */
    private function design(array $coverage, string $size = 'medium'): CustomDesign
    {
        return CustomDesign::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->shirt->product_id,
            'recipe' => ['base_style' => 't-shirt', 'size' => $size, 'elements' => ['text' => [], 'shapes' => [], 'logos' => [['scale' => 1]]]],
            'ink_coverage' => $coverage + ['cyan' => 0, 'magenta' => 0, 'yellow' => 0, 'black' => 0],
        ]);
    }

    private function order(?CustomDesign $design, int $quantity = 1): Order
    {
        $order = Order::create([
            'order_number' => 'ORDR-' . strtoupper(uniqid()), 'user_id' => $this->customer->id,
            'status' => 'pending', 'total_amount' => 100 * $quantity,
        ]);
        OrderItem::create([
            'order_id' => $order->order_id, 'product_id' => $this->shirt->product_id,
            'custom_design_id' => $design?->custom_design_id, 'quantity' => $quantity, 'price' => 100,
        ]);

        return $order;
    }

    /** A review with No ink turned off, which the panel sends as by size. */
    private function review(Order $order, array $extra = [])
    {
        Sanctum::actingAs($this->user('admin', 'a@example.test'));

        return $this->from('/admin/orders')->post("/admin/orders/{$order->order_id}/review", ['status' => 'approved'] + $extra + ['ink_basis' => 'size']);
    }

    private function stock(string $channel): float
    {
        return (float) $this->bottles[$channel]->refresh()->stock_quantity;
    }

    public function test_by_size_each_ink_covers_its_share_of_the_print_area(): void
    {
        // The artwork is half cyan, but by size cyan covers 30% of the print:
        // 30% of 1000 cm² at 0.01 ml/cm² is 3 ml, not the 5 ml measured.
        $order = $this->order($this->design(['cyan' => 0.5]));

        $this->review($order)->assertSessionMissing('error');

        $this->assertSame(97.0, $this->stock('cyan'));
        $this->assertSame(97.0, $this->stock('magenta'));   // 30%
        $this->assertSame(97.5, $this->stock('yellow'));    // 25%
        $this->assertSame(98.5, $this->stock('black'));     // 15%
        $this->assertSame(InkEstimator::BY_SIZE, $order->refresh()->ink_basis);
    }

    public function test_the_reviewer_can_switch_to_measured(): void
    {
        $order = $this->order($this->design(['cyan' => 0.5]));

        $this->review($order, ['ink_basis' => 'measured'])->assertSessionMissing('error');

        $this->assertSame(95.0, $this->stock('cyan'));
        $this->assertSame(100.0, $this->stock('black'));
        $this->assertSame(InkEstimator::MEASURED, $order->refresh()->ink_basis);
    }

    public function test_by_size_follows_the_size_not_the_artwork(): void
    {
        $heavy = $this->order($this->design(['cyan' => 0.9]));
        $light = $this->order($this->design(['cyan' => 0.01]));
        $large = $this->order($this->design(['cyan' => 0.01], 'large'));

        $this->review($heavy);
        $this->assertSame(97.0, $this->stock('cyan'));
        $this->review($light);
        $this->assertSame(94.0, $this->stock('cyan'));      // the same 3 ml again
        $this->review($large);
        $this->assertSame(89.5, $this->stock('cyan'));      // 30% of 1500 cm²: 4.5 ml
    }

    public function test_admins_set_each_inks_coverage_by_size(): void
    {
        Sanctum::actingAs($this->user('admin', 'a@example.test'));
        $rates = collect(CustomizationRate::DEFINITIONS)->map(fn ($d) => $d['default'])->all();

        $this->put(route('admin.customization-pricing.update'), [
            'rates' => $rates,
            'ink' => ['cyan' => ['raw_material_id' => $this->bottles['cyan']->raw_material_id, 'ml_per_cm2' => 0.01, 'size_coverage' => 12.5]],
        ])->assertRedirect(route('admin.customization-pricing.index'));

        InkChannel::flushCache();
        $this->assertSame(0.125, InkChannel::rates()['cyan']['size_coverage']);
        // Untouched channels keep the built-in figure.
        $this->assertSame(0.15, InkChannel::rates()['black']['size_coverage']);

        $this->review($this->order($this->design(['cyan' => 0.5])));
        $this->assertSame(98.75, $this->stock('cyan'));      // 12.5% of 1000 cm²

        $this->put(route('admin.customization-pricing.update'), [
            'rates' => $rates,
            'ink' => ['cyan' => ['size_coverage' => 101]],
        ])->assertSessionHasErrors(['ink.cyan.size_coverage' => 'A coverage by size can be at most 100%.']);
    }

    public function test_the_panel_offers_the_choice_and_shows_its_working(): void
    {
        $order = $this->order($this->design(['cyan' => 0.5]), quantity: 2);
        Sanctum::actingAs($this->user('admin', 'a@example.test'));

        $data = $this->get("/admin/orders/{$order->order_id}/materials?ink=size")->assertOk()->json();
        $this->assertSame(['basis' => 'size', 'applies' => true, 'has_ink' => true], $data['ink']);
        $cyan = collect($data['lines'])->firstWhere('id', $this->bottles['cyan']->raw_material_id);
        $this->assertSame('6', $cyan['quantity']);
        $this->assertStringContainsString('30% Cyan coverage of 1000 cm² (by size, not the artwork, size M)', $cyan['notes'][0]);

        $measured = $this->get("/admin/orders/{$order->order_id}/materials?ink=measured")->assertOk()->json();
        $this->assertSame('measured', $measured['ink']['basis']);
        $cyan = collect($measured['lines'])->firstWhere('id', $this->bottles['cyan']->raw_material_id);
        $this->assertSame('10', $cyan['quantity']);
        $this->assertStringContainsString('measured from the print', $cyan['notes'][0]);

        // Nothing designed, nothing to choose.
        $plain = $this->order(null);
        $this->assertFalse($this->get("/admin/orders/{$plain->order_id}/materials")->json('ink.applies'));
    }

    public function test_the_shortage_check_uses_the_chosen_way(): void
    {
        // 4 ml of cyan: enough by size (3 ml), not measured (5 ml).
        $this->bottles['cyan']->update(['stock_quantity' => 4]);
        $order = $this->order($this->design(['cyan' => 0.5]));

        $this->review($order, ['ink_basis' => 'measured'])->assertSessionHas('error');
        $this->assertSame('pending', $order->refresh()->status);

        $this->review($order)->assertSessionMissing('error');
        $this->assertSame(1.0, $this->stock('cyan'));
    }

    public function test_once_reserved_the_order_says_its_ink_was_by_size(): void
    {
        $order = $this->order($this->design(['cyan' => 0.5]));
        $this->review($order);

        Sanctum::actingAs($this->user('staff', 'st@example.test'));
        $this->get("/staff/orders/{$order->order_id}/materials")->assertOk()
            ->assertJsonPath('stage', 'consume')
            ->assertJson(['note' => 'These left the shelf when the order was approved. Starting production marks them used — stock does not move again. Its ink was worked out by size, not from the artwork.']);
    }

    public function test_an_order_reviewed_before_there_was_a_choice_counts_as_measured(): void
    {
        // Until it is reviewed, no ink: No ink is where a review starts.
        $order = $this->order($this->design(['cyan' => 0.5]));
        $this->assertSame(InkEstimator::NONE, $order->inkBasis());

        $order->update(['status' => 'approved']);
        $this->assertSame(InkEstimator::MEASURED, $order->refresh()->inkBasis());
    }
}
