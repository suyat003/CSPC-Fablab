<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A supply the shop makes things from, counted in its own `unit`.
 *
 * Table raw_materials. Bills of materials, finishes, the ink channels
 * (InkChannel) and the transfer sheet (TransferSheet) point at the
 * materials they use up, and orders draw on them through those links.
 * stock_quantity is what is on the shelf, to four decimals because a small
 * print draws very little ink. low_stock_threshold drives the low-stock
 * alerts, and department picks its section of the materials report.
 * Deleting one only soft-deletes it.
 *
 * Usage, corrections, order draws, purchase order deliveries and the
 * materials import all go through Services\RawMaterialStockService, which
 * moves stock_quantity and the units_* report counters together and writes
 * a ledger row for each (RawMaterialMovement, see movements()).
 */
class RawMaterial extends Model
{
    use SoftDeletes;
    use Concerns\TracksStockLevel;
    use Concerns\HasStoredImage;

    protected $primaryKey = 'raw_material_id';

    protected string $stockColumn = 'stock_quantity';
    protected string $stockItemType = 'Raw Material';

    protected string $imageColumn = 'image_path';
    protected string $imageDirectory = 'raw-materials';

    protected $appends = ['image_url'];

    protected $fillable = [
        'name',
        'image_path',
        'supplier_id',
        'cost_per_unit',
        'stock_quantity',
        'units_on_display',
        'units_sponsored',
        'units_damaged',
        'units_consumed',
        'low_stock_threshold',
        'unit',
        'description',
        'department',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    /**
     * The stock ledger — every deduction, correction and reversal, newest
     * first. Written only by RawMaterialStockService.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(RawMaterialMovement::class, 'raw_material_id', 'raw_material_id')
            ->latest('movement_id');
    }
}
