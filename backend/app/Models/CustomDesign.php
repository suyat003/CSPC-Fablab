<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A design a customer made on one product in the 3D studio.
 *
 * Table custom_designs. The customer keeps it in My Designs, and cart and
 * order lines point at it by custom_design_id. `recipe` (JSON) is what the
 * studio rebuilds it from: the text, shapes and uploaded images with their
 * Size slider values, the size, the finish (texture_id or color_id) and
 * LED lighting. `snapshot` is a picture of the model, used as its
 * thumbnail. When it is saved, the flat print the studio exports is
 * measured into ink_coverage and kept as print_image, with its panels in
 * print_zones: see Http\Controllers\Concerns\SavesCustomDesign.
 *
 * price_breakdown lists every charge it adds to the product's price, at
 * the Customization Pricing rates (CustomizationRate) and the finish's
 * price_modifier; calculated_price is the total the cart charges.
 * customizationUnits() is the same tally as units per rate, which
 * Services\OrderStockService turns into the materials an order draws.
 * texture() and color() look the finish up from the recipe: they are not
 * Eloquent relations.
 */
class CustomDesign extends Model
{
    /**
     * How far the Size slider lets an uploaded image be scaled.
     *
     * The image's fee pays for the print, so it tracks how large the customer
     * prints it: half size costs half, double size costs double. Scales outside
     * the slider's own range are clamped, so a hand-edited recipe can't buy a
     * free or negative logo. The rate itself is admin-editable — see
     * App\Models\CustomizationRate.
     */
    public const LOGO_MIN_SCALE = 0.1;
    public const LOGO_MAX_SCALE = 5.0;

    /**
     * The Size slider ranges for text and shapes, matching the studio's own.
     *
     * The panel asked for customization prices to vary with the size of the
     * design, so a line of text and a shape are charged the way an uploaded
     * image is: their rate at 1× size, in proportion to the size they are
     * printed at. Left at 1×, they cost what they always did.
     */
    public const TEXT_MIN_SCALE = 0.5;
    public const TEXT_MAX_SCALE = 4.0;
    public const SHAPE_MIN_SCALE = 0.1;
    public const SHAPE_MAX_SCALE = 5.0;

    protected $primaryKey = 'custom_design_id';

    protected $fillable = [
        'user_id',
        'product_id',
        'recipe',
        'snapshot',
        'ink_coverage',
        'print_image',
        'print_zones',
    ];

    protected $casts = [
        'recipe' => 'array',
        'ink_coverage' => 'array',
        'print_zones' => 'array',
    ];

    /**
     * Ship the itemised charges with the design wherever it is serialised, so
     * the admin order inspector can show why a tailored item costs what it does.
     */
    protected $appends = ['price_breakdown', 'summary'];

    /** Memoised finish lookups — the breakdown and the price both want them. */
    private ?Texture $resolvedTexture = null;
    private bool $textureResolved = false;
    private ?Color $resolvedColor = null;
    private bool $colorResolved = false;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'custom_design_id', 'custom_design_id');
    }

    /**
     * The flat print the studio exported when this design was saved, as a
     * URL a template can show. Null for a design saved before prints were
     * kept — its ink is estimated from the recipe instead.
     *
     * Root-relative rather than asset(), deliberately: the order screens
     * crop this image on a canvas to show each panel, and a canvas that has
     * drawn a cross-origin image can't be read back. APP_URL says 127.0.0.1
     * while a browser may well be on localhost, and that is cross-origin.
     */
    public function getPrintImageUrlAttribute(): ?string
    {
        $value = $this->print_image;

        if (blank($value)) {
            return null;
        }

        if (str_starts_with($value, 'data:') || str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return \App\Support\ImageUrl::path($value);
    }

    /**
     * Look up the Texture record referenced by this design's recipe (if any).
     */
    public function texture()
    {
        if ($this->textureResolved) return $this->resolvedTexture;

        $this->textureResolved = true;
        $textureId = $this->recipe['texture_id'] ?? null;
        $this->resolvedTexture = $textureId ? Texture::withTrashed()->find($textureId) : null;

        return $this->resolvedTexture;
    }

    /**
     * Look up the plain Color referenced by this design's recipe (if any).
     */
    public function color()
    {
        if ($this->colorResolved) return $this->resolvedColor;

        $this->colorResolved = true;
        $colorId = $this->recipe['color_id'] ?? null;
        $this->resolvedColor = $colorId ? Color::withTrashed()->find($colorId) : null;

        return $this->resolvedColor;
    }

    /**
     * The single finish charge for this design.
     *
     * A product is either plain or patterned, so the customizer only ever lets
     * one of the two be picked. If a hand-edited recipe names both, the texture
     * wins and the color is ignored — never both, which would double-charge.
     *
     * @return array{label: string, amount: float}|null
     */
    public function finishLine(): ?array
    {
        $texture = $this->texture();
        if ($texture) {
            return $texture->price_modifier
                ? ['label' => trim(($texture->name ?? 'Texture') . ' texture'), 'amount' => (float) $texture->price_modifier]
                : null;
        }

        $color = $this->color();
        if ($color && $color->price_modifier) {
            return ['label' => trim(($color->name ?? 'Color') . ' finish'), 'amount' => (float) $color->price_modifier];
        }

        return null;
    }

    /**
     * The Size slider value an uploaded image is printed at, clamped to the
     * range the slider itself offers.
     */
    public static function normalisedLogoScale($scale): float
    {
        $value = is_numeric($scale) ? (float) $scale : 1.0;

        return max(self::LOGO_MIN_SCALE, min(self::LOGO_MAX_SCALE, $value));
    }

    /** What one uploaded image costs at the given Size slider value. */
    public static function logoFee($scale): float
    {
        return round(CustomizationRate::amountFor('logo') * self::normalisedLogoScale($scale), 2);
    }

    /**
     * The Size slider value of each text line, or each shape, clamped to its
     * slider's range — so a hand-edited recipe can't buy a free or negative one.
     *
     * @param  'text'|'shapes'  $kind
     * @return list<float>
     */
    private function elementScales(string $kind): array
    {
        [$min, $max] = $kind === 'text'
            ? [self::TEXT_MIN_SCALE, self::TEXT_MAX_SCALE]
            : [self::SHAPE_MIN_SCALE, self::SHAPE_MAX_SCALE];

        $elements = $this->recipe['elements'][$kind] ?? [];

        return array_map(function ($element) use ($min, $max) {
            $scale = is_array($element) && is_numeric($element['scale'] ?? null) ? (float) $element['scale'] : 1.0;

            return max($min, min($max, $scale));
        }, is_array($elements) ? array_values($elements) : []);
    }

    /**
     * "Custom text × 2", and when any is printed bigger or smaller than 1×,
     * at what sizes: "Custom text × 2 at 1×, 2.5× size".
     *
     * @param  list<float>  $scales
     */
    private static function sizedLabel(string $label, array $scales): string
    {
        $text = $label . ' × ' . count($scales);

        $allAtOne = collect($scales)->every(fn (float $scale) => abs($scale - 1.0) < 0.0001);

        return $allAtOne
            ? $text
            : $text . ' at ' . implode(', ', array_map(fn (float $scale) => self::formatScale($scale) . '×', $scales)) . ' size';
    }

    /**
     * How many units of each customization option this design uses, as
     * `rate_key => units`.
     *
     * The same tally the price breakdown works from, in the one shape both the
     * money side and the material side can use: multiply by the option's rate
     * for a charge, or by its bill of materials for a draw on the shelf.
     * Options the design doesn't use are absent rather than zero.
     *
     * Text, shapes and uploaded images count as their Size slider values
     * rather than as one each, because that is what they actually cost in
     * ink — and it keeps the material draw in step with the fee, which scales
     * the same way.
     *
     * @return array<string, float>
     */
    public function customizationUnits(): array
    {
        $elements = $this->recipe['elements'] ?? [];
        $units = [];

        if ($textScale = array_sum($this->elementScales('text'))) {
            $units['text'] = round($textScale, 4);
        }

        if ($shapeScale = array_sum($this->elementScales('shapes'))) {
            $units['shape'] = round($shapeScale, 4);
        }

        $logoScale = 0.0;
        foreach ($elements['logos'] ?? [] as $logo) {
            $logoScale += self::normalisedLogoScale($logo['scale'] ?? null);
        }
        if ($logoScale > 0) {
            $units['logo'] = round($logoScale, 4);
        }

        if (!empty($this->recipe['features']['led_lighting'])) {
            $units['led_lighting'] = 1.0;
        }

        // Only one size ever applies — the one the customer ordered.
        if ($sizeKey = CustomizationRate::keyForSize($this->recipe['size'] ?? null)) {
            $units[$sizeKey] = 1.0;
        }

        return $units;
    }

    /**
     * Every charge this design adds on top of the product's own price, itemised.
     * Deliberately free of the product relation so serialising a design doesn't
     * pull one in.
     */
    public function getPriceBreakdownAttribute(): array
    {
        $elements = $this->recipe['elements'] ?? [];
        $lines = [];

        // Text and shapes, each charged at the size it is printed at.
        if ($textScales = $this->elementScales('text')) {
            $lines[] = [
                'label' => self::sizedLabel('Custom text', $textScales),
                'amount' => round(array_sum($textScales) * CustomizationRate::amountFor('text'), 2),
            ];
        }

        if ($shapeScales = $this->elementScales('shapes')) {
            $lines[] = [
                'label' => self::sizedLabel('Custom shapes', $shapeScales),
                'amount' => round(array_sum($shapeScales) * CustomizationRate::amountFor('shape'), 2),
            ];
        }

        // One line per image — they are priced individually because each is
        // printed at its own size.
        foreach (array_values($elements['logos'] ?? []) as $index => $logo) {
            $scale = self::normalisedLogoScale($logo['scale'] ?? null);
            $lines[] = [
                'label' => 'Uploaded image ' . ($index + 1) . ' at ' . self::formatScale($scale) . '× size',
                'amount' => self::logoFee($scale),
            ];
        }

        // The size the customer ordered. Only one applies, and it is free
        // unless an admin has priced that size.
        if ($sizeKey = CustomizationRate::keyForSize($this->recipe['size'] ?? null)) {
            $sizeAmount = CustomizationRate::amountFor($sizeKey);
            if ($sizeAmount) {
                $lines[] = [
                    'label' => 'Size: ' . CustomizationRate::DEFINITIONS[$sizeKey]['label'],
                    'amount' => $sizeAmount,
                ];
            }
        }

        if (!empty($this->recipe['features']['led_lighting'])) {
            $lines[] = [
                'label' => 'Internal LED lighting',
                'amount' => CustomizationRate::amountFor('led_lighting'),
            ];
        }

        if ($finish = $this->finishLine()) {
            $lines[] = $finish;
        }

        return $lines;
    }

    /**
     * What the design is, in plain words, for the order screens: the size
     * and finish the customer picked, every line of text as they typed it,
     * and how many images and shapes went on. Serialised with the design so
     * the admin and staff modals, which render from JSON, can say the same
     * things the customer's own order details say.
     *
     * @return array{size: ?string, size_short: ?string, finish: ?string, text: string[], logos: int, shapes: int, led_lighting: bool}
     */
    public function getSummaryAttribute(): array
    {
        $recipe = $this->recipe ?? [];
        $elements = $recipe['elements'] ?? [];
        $sizeKey = CustomizationRate::keyForSize($recipe['size'] ?? null);

        $finish = null;
        if ($texture = $this->texture()) {
            $finish = trim(($texture->name ?? 'Texture') . ' texture');
        } elseif ($color = $this->color()) {
            $finish = $color->name;
        } elseif (! empty($recipe['color_hex'])) {
            $finish = strtoupper($recipe['color_hex']);
        }

        return [
            'size' => $sizeKey ? CustomizationRate::DEFINITIONS[$sizeKey]['label'] : null,
            'size_short' => $sizeKey ? CustomizationRate::DEFINITIONS[$sizeKey]['short'] : null,
            'finish' => $finish,
            'text' => collect($elements['text'] ?? [])
                ->map(fn ($line) => trim((string) ($line['text'] ?? '')))
                ->filter(fn ($line) => $line !== '')
                ->values()
                ->all(),
            'logos' => count($elements['logos'] ?? []),
            'shapes' => count($elements['shapes'] ?? []),
            'led_lighting' => ! empty($recipe['features']['led_lighting']),
        ];
    }

    public function getCalculatedPriceAttribute()
    {
        $basePrice = $this->product->price ?? 0;
        $extra = array_sum(array_column($this->price_breakdown, 'amount'));

        return $basePrice + $extra;
    }

    /** "1", "0.5", "2.5" — trailing zeros trimmed so labels read naturally. */
    private static function formatScale(float $scale): string
    {
        return rtrim(rtrim(number_format($scale, 2, '.', ''), '0'), '.');
    }
}
