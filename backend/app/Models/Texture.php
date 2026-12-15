<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A patterned finish a customer can pick for a product in the 3D studio.
 *
 * Table textures; product_textures says which products offer it. Unlike a
 * Color, a texture is stocked: an order takes one stock_quantity unit per
 * item made in it when its price is confirmed, and gives it back if
 * cancelled (Services\OrderStockService, with no ledger), and purchase
 * orders restock it. A raw material linked to it is drawn as well
 * (Concerns\ConsumesRawMaterial). price_modifier is what it adds to a
 * design's price. low_stock_threshold drives its low-stock alerts; the
 * units_* counters, typed in on the texture form, and department feed the
 * materials report.
 *
 * customizerPayload() is the catalogue the studio's renderer reads on
 * every page that shows a design, retired textures included.
 */
class Texture extends Model
{
    use SoftDeletes;
    use Concerns\ConsumesRawMaterial;
    use Concerns\TracksStockLevel;
    use Concerns\HasStoredImage;

    protected $primaryKey = 'texture_id';

    protected string $stockColumn = 'stock_quantity';
    protected string $stockItemType = 'Texture';

    protected string $imageColumn = 'image_path';
    protected string $imageDirectory = 'textures';

    protected $appends = ['image_url'];

    protected $fillable = [
        'name',
        'image_path',
        'description',
        'supplier_id',
        'cost_per_unit',
        'stock_quantity',
        'units_on_display',
        'units_sponsored',
        'units_damaged',
        'units_consumed',
        'low_stock_threshold',
        'unit',
        'price_modifier',
        'department',
        'raw_material_id',
        'material_quantity',
    ];

    protected $casts = [
        'material_quantity' => 'float',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_textures', 'texture_id', 'product_id')
            ->withTimestamps();
    }

    /**
     * The shape the customizer's JavaScript wants a texture in.
     *
     * Any page that renders a 3D design — the studio, My Designs, the admin and
     * staff order inspectors — has to ship this catalogue, because a saved
     * recipe stores only a texture_id and the renderer resolves the image from
     * here. Without it every previewed model comes out blank white.
     *
     * @param  \Illuminate\Support\Collection<int, self>|null  $textures
     */
    public static function customizerPayload($textures = null)
    {
        // Retired textures are included: this catalogue exists to resolve
        // designs that were already saved, and those keep their finish.
        $textures ??= self::withTrashed()->get();

        return $textures->map(fn($texture) => [
            'id' => $texture->texture_id,
            'name' => $texture->name,
            'image_path' => $texture->image_url,
            'price_modifier' => (float) ($texture->price_modifier ?? 0),
        ])->values();
    }
}
