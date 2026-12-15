<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One machine or piece of equipment in the FabLab's fixed-asset register.
 *
 * Table equipment. It records the name, brand, property number, date
 * acquired, cost, notes and, optionally, the supplier it came from; it has
 * no stock, and orders never touch it. `status` is free text: the forms
 * offer Serviceable (the default) and Non-Serviceable. Admins keep it in
 * Admin\EquipmentController, and the Inventory of Machinery and Equipment
 * report lists it (EquipmentDocxGenerator writes the Word file). Deleting
 * one only soft-deletes it.
 */
class Equipment extends Model
{
    use SoftDeletes;

    protected $table = 'equipment';
    protected $primaryKey = 'equipment_id';

    protected $fillable = [
        'name',
        'brand',
        'supplier_id',
        'property_no',
        'date_acquired',
        'cost',
        'status',
        'notes',
    ];

    protected $casts = [
        'date_acquired' => 'date',
        'cost' => 'decimal:2',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }
}
