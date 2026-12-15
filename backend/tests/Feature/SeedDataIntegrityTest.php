<?php

namespace Tests\Feature;

use App\Enums\StockMovementReason;
use App\Models\Category;
use App\Models\Color;
use App\Models\CustomizationRate;
use App\Models\CustomizationRateMaterial;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use ReflectionClass;
use Tests\TestCase;

/**
 * Guards the two rules the demo data used to break.
 *
 * Raw materials were seeded twice — once in `raw_materials` and again as
 * products in a "Raw Materials" category — with two stock figures that drifted
 * apart. And the four report counters were typed as literals, so seeded data
 * showed consumption that had never happened.
 */
class SeedDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_there_is_no_raw_materials_product_category(): void
    {
        // Raw materials are not products. They live in `raw_materials`, are
        // drawn down by a bill of materials and restocked by purchase orders.
        $this->assertSame(0, Category::where('name', 'Raw Materials')->count());
    }

    public function test_no_raw_material_is_also_seeded_as_a_product(): void
    {
        $productNames = Product::pluck('name')->map(fn ($n) => strtolower($n));

        foreach (RawMaterial::pluck('name') as $materialName) {
            $this->assertFalse(
                $productNames->contains(strtolower($materialName)),
                "\"{$materialName}\" is seeded as both a raw material and a product."
            );
        }
    }

    public function test_every_report_counter_equals_its_ledger_total(): void
    {
        $buckets = [
            'units_consumed' => StockMovementReason::Consumed,
            'units_damaged' => StockMovementReason::Damaged,
            'units_sponsored' => StockMovementReason::Sponsored,
            'units_on_display' => StockMovementReason::OnDisplay,
        ];

        foreach (RawMaterial::with('movements')->get() as $material) {
            foreach ($buckets as $column => $reason) {
                $fromLedger = $material->movements
                    ->where('reason', $reason)
                    ->sum(fn ($m) => (float) $m->quantity);

                $this->assertEqualsWithDelta(
                    $fromLedger,
                    (float) $material->$column,
                    0.001,
                    "{$material->name}.{$column} does not match its usage ledger."
                );
            }
        }
    }

    public function test_everything_stocked_is_seeded_with_a_listed_unit(): void
    {
        $allowed = \App\Enums\MaterialUnit::values();

        $rows = RawMaterial::all()
            ->concat(Product::all())
            ->concat(\App\Models\Texture::all());

        foreach ($rows as $row) {
            $this->assertContains(
                $row->unit,
                $allowed,
                "\"{$row->name}\" is seeded with \"{$row->unit}\", which the unit dropdown does not offer."
            );
        }
    }

    public function test_the_seeded_ledger_is_not_empty(): void
    {
        // An empty log would make the assertion above pass trivially.
        $this->assertGreaterThan(0, RawMaterialMovement::count());
    }

    public function test_every_customizable_product_has_a_model_to_open_in(): void
    {
        // The studio renders five shapes and defaults to the t-shirt for
        // anything else, so a customizable product it cannot match came out as
        // a shirt wearing that product's name — an ID lace, an oak plaque.
        foreach (Product::where('is_customizable', true)->get() as $product) {
            $this->assertNotNull(
                $product->customizerShape(),
                "\"{$product->name}\" is marked customizable, but the studio has no model for it."
            );
        }
    }

    public function test_every_shape_the_studio_renders_has_a_product_behind_it(): void
    {
        // The converse of the test above, and the gap it left: a shape can have
        // a loader, a GLB and a button in the base-style picker while no product
        // is marked customizable for it. Nothing fails — the studio renders it
        // perfectly for anyone who starts a design from scratch — but it is
        // unreachable from the shop, which is where customers actually begin.
        // The umbrella and the bag sat like that.
        $shapes = (new ReflectionClass(Product::class))->getConstant('CUSTOMIZER_SHAPES');

        $covered = Product::where('is_customizable', true)->get()
            ->map(fn (Product $p) => $p->customizerShape())
            ->filter()
            ->unique();

        foreach ($shapes as $shape) {
            $this->assertTrue(
                $covered->contains($shape),
                "The studio renders \"{$shape}\" but no seeded product opens in it, so customers can only reach it by starting from scratch."
            );
        }
    }

    public function test_only_customizable_products_are_assigned_textures(): void
    {
        foreach (Product::has('textures')->get() as $product) {
            $this->assertTrue(
                (bool) $product->is_customizable,
                "\"{$product->name}\" has textures assigned but never opens in the customizer."
            );
        }
    }

    public function test_every_seeded_texture_comes_up_with_its_image(): void
    {
        // A texture with no image is not a broken picture, it is a finish that
        // renders as flat white in the studio and gives no clue why. All six
        // used to arrive that way and had to be uploaded by hand after every
        // migrate:fresh, so this holds the seeder to shipping them.
        $textures = \App\Models\Texture::all();

        $this->assertNotEmpty($textures, 'No textures were seeded at all.');

        foreach ($textures as $texture) {
            $this->assertNotNull(
                $texture->image_url,
                "Texture \"{$texture->name}\" seeded without an image, so it renders as flat white."
            );

            $this->assertTrue(
                \Illuminate\Support\Facades\Storage::disk('uploads')->exists($texture->image_path),
                "Texture \"{$texture->name}\" points at \"{$texture->image_path}\", which is not on the public disk."
            );
        }
    }

    public function test_the_id_lace_has_a_bill_of_materials(): void
    {
        $lace = Product::where('sku', 'IDL-LACE-STD')->firstOrFail();

        $this->assertNotEmpty($lace->rawMaterials);
        $this->assertTrue(
            $lace->rawMaterials->contains(fn ($m) => $m->name === 'Lanyard Metal Clip'),
            'The ID lace should draw on the metal clip.'
        );
    }

    public function test_print_consumables_are_only_drawn_when_something_is_printed(): void
    {
        // The flag only makes sense where an order can arrive without a design.
        foreach (Product::with('rawMaterials')->where('is_customizable', false)->get() as $product) {
            foreach ($product->rawMaterials as $material) {
                $this->assertFalse(
                    (bool) $material->pivot->requires_design,
                    "\"{$product->name}\" never opens in the studio, so its \"{$material->name}\" would never be drawn."
                );
            }
        }

        $mug = Product::where('sku', 'MG-WHT-11')->firstOrFail();

        // The mug's print — its sheet and its ink — is measured off the
        // design, so its own bill carries neither: a fixed sheet here would
        // charge a 2×2 sticker a whole A4 on top of the measured piece.
        $this->assertFalse(
            $mug->rawMaterials->contains(fn ($m) => str_contains($m->name, 'Transfer Paper') || str_contains($m->name, 'Ink')),
            'The mug should carry no print consumables of its own; they are measured.'
        );

        // And whatever it does carry only moves when something is printed:
        // ordering a plain one hands over the blank and prints nothing.
        foreach ($mug->rawMaterials as $material) {
            $this->assertTrue(
                (bool) $material->pivot->requires_design,
                "The mug's \"{$material->name}\" is drawn even on a plain order."
            );
        }

        // The opposite case, and the one easy to get wrong: an ID lace is
        // printed as part of being made and cannot be ordered blank, so *all*
        // of its lines are unconditional — the ink included. Flagging the ink
        // there would mean a lace never drew any.
        $lace = Product::where('sku', 'IDL-LACE-STD')->firstOrFail();

        foreach ($lace->rawMaterials as $material) {
            $this->assertFalse(
                (bool) $material->pivot->requires_design,
                "The lace's \"{$material->name}\" would never be drawn: a lace has no design to require."
            );
        }
    }

    public function test_a_customizable_product_carries_no_ink_of_its_own(): void
    {
        // What gets printed on a designable product is the customer's choice,
        // so its ink is billed per element rather than as a fixed split. A
        // default here charged every design for black whether its artwork used
        // any or not.
        foreach (Product::with('rawMaterials')->where('is_customizable', true)->get() as $product) {
            foreach ($product->rawMaterials as $material) {
                $this->assertStringNotContainsString(
                    'Ink',
                    $material->name,
                    "\"{$product->name}\" is customizable, so \"{$material->name}\" belongs to the customization BOM."
                );
            }
        }

        // And the converse: a lace is printed as part of being made, so its
        // ink stays on the product.
        $lace = Product::where('sku', 'IDL-LACE-STD')->firstOrFail();
        $this->assertTrue($lace->rawMaterials->contains(fn ($m) => str_contains($m->name, 'Ink')));
    }

    public function test_the_garments_are_stocked_per_size_and_colour_and_the_mugs_are_not(): void
    {
        // The shop keeps blanks per colour and per size, so the shirt and
        // the polos carry a grid whose cells add up to the figure the
        // product seeder gave them; a mug comes in one size with no colour
        // assigned and keeps its single figure.
        foreach (['TS-CTN-WHT', 'PL-PQE-WHT', 'PL-PQE-NVY'] as $sku) {
            $product = Product::where('sku', $sku)->with('variants')->firstOrFail();
            $this->assertTrue($product->has_sizes, "\"{$product->name}\" should come in sizes.");
            $this->assertTrue($product->hasColorVariants(), "\"{$product->name}\" should be stocked per colour.");
            $this->assertGreaterThan(8, $product->variants->count(), "\"{$product->name}\" should have a cell per size and colour.");
            $this->assertSame((int) $product->stock, (int) $product->variants->sum('stock'), "\"{$product->name}\"'s cells should add up to its stock.");
        }

        foreach (['MG-WHT-11', 'MG-BLK-11', 'UMB-AUT-WHT', 'TB-CVS-NAT'] as $sku) {
            $product = Product::where('sku', $sku)->with('variants')->firstOrFail();
            $this->assertFalse($product->has_sizes, "\"{$product->name}\" comes in one size.");
            $this->assertCount(0, $product->variants, "\"{$product->name}\" should keep a single stock figure.");
        }

        // And one cell is seeded low, so the demo has a per-cell alert to show.
        $low = Product::where('sku', 'TS-CTN-WHT')->firstOrFail()->variants()->with('color')->get()
            ->first(fn ($v) => $v->label === 'Navy Blue · 5XL');
        $this->assertNotNull($low);
        $this->assertSame(1, $low->stock);
    }

    public function test_every_customizable_product_can_have_its_ink_measured(): void
    {
        // Measured ink needs two things: the product's printable area, and
        // the printer's channels pointing at bottles. Without either, a
        // design falls back to the element BOMs — which now carry no ink —
        // and a customized order would draw none at all.
        foreach (Product::where('is_customizable', true)->get() as $product) {
            $this->assertGreaterThan(
                0,
                (float) $product->print_area_cm2,
                "\"{$product->name}\" is customizable but has no printable area, so its designs' ink cannot be measured."
            );
        }

        $linked = \App\Models\InkChannel::linkedMaterials();
        $this->assertSame(['cyan', 'magenta', 'yellow', 'black'], array_keys($linked), 'Every channel should point at its bottle.');

        $names = \App\Models\RawMaterial::whereIn('raw_material_id', $linked)->pluck('name', 'raw_material_id');
        foreach ($linked as $channel => $materialId) {
            $this->assertSame('Sublimation Ink (' . ucfirst($channel) . ')', $names[$materialId]);
        }
    }

    public function test_the_customizer_options_that_cost_something_are_mapped(): void
    {
        // Not every option: small and medium fit the blank's own sheet, so
        // they draw nothing on purpose. Lighting is the one element that
        // takes a part off the shelf, and it was collecting a fee against
        // nothing before the customization BOM existed.
        $this->assertNotEmpty(
            CustomizationRate::materialsFor('led_lighting'),
            "The 'led_lighting' option is charged for but draws no materials."
        );

        // Text, shapes and images take only ink, and ink is measured off the
        // print rather than listed here. A figure here would be skipped by
        // every product with a print area, and charge the ones without one a
        // guess — so there must be none.
        foreach (['text', 'shape', 'logo'] as $key) {
            $this->assertSame([], CustomizationRate::materialsFor($key), "The '{$key}' option should draw no fixed ink; ink is measured.");
        }

        // No size draws anything: a cut transfer is the same size on every
        // garment, and the paper it takes is measured off the print.
        foreach (CustomizationRate::sizes() as $size) {
            $this->assertSame([], CustomizationRate::materialsFor($size['rate_key']), "The {$size['rate_key']} size should draw no fixed materials; paper is measured.");
        }

        // Which needs the sheet to be stocked as something.
        $sheet = \App\Models\TransferSheet::current();
        $this->assertTrue(\App\Models\TransferSheet::configured(), 'The transfer sheet should point at the seeded paper.');
        $this->assertSame(
            'Sublimation Transfer Paper (A4)',
            \App\Models\RawMaterial::find($sheet['raw_material_id'])?->name
        );
    }

    public function test_every_seeded_option_material_resolves_to_a_real_material(): void
    {
        // The seeder maps by name, so a rename in RawMaterialSeeder would
        // silently drop a line rather than fail.
        $mapped = CustomizationRateMaterial::pluck('raw_material_id')->unique();

        $this->assertSame(
            $mapped->count(),
            RawMaterial::whereIn('raw_material_id', $mapped)->count(),
            'A customization option is mapped to a material that no longer exists.'
        );
    }

    public function test_only_the_paid_finishes_draw_a_dye(): void
    {
        // The blank garment already is white, black, grey or navy — nothing is
        // applied, which is why those four are free. The paid ones are dyed,
        // and that dye is what the surcharge pays for.
        $colors = Color::all();

        foreach ($colors as $color) {
            $paid = $color->price_modifier > 0;

            $this->assertSame(
                $paid,
                $color->raw_material_id !== null,
                $paid
                    ? "{$color->name} charges a surcharge but draws no dye."
                    : "{$color->name} is free but draws a dye."
            );
        }

        $this->assertGreaterThan(0, $colors->where('price_modifier', '>', 0)->count());
    }

    /**
     * The panel: remove 3D printing and focus on customization. The demo stock
     * that runs out, and the draft order that restocks it, is a pressing
     * consumable now, not printer filament. (The lab's own 3D printers stay
     * in Machinery & Equipment: they are assets it owns, not a service.)
     */
    public function test_the_demo_data_sells_customisation_not_3d_printing(): void
    {
        $this->assertSame(0, RawMaterial::where('name', 'like', '%filament%')->count());

        $vinyl = RawMaterial::where('name', 'Heat Transfer Vinyl (White)')->sole();
        $this->assertEquals(0, $vinyl->stock_quantity, 'Still the out-of-stock example.');
        $this->assertTrue(
            \App\Models\PurchaseOrderItem::where('raw_material_id', $vinyl->raw_material_id)->exists(),
            'The draft purchase order restocks it.'
        );
    }
}
