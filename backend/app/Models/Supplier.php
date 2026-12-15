<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A company the FabLab buys from, with its contact details.
 *
 * Table suppliers. Raw materials, textures and equipment name their
 * supplier, purchase orders are made out to one, and product_suppliers
 * (Product::suppliers()) holds each supplier's cost for a product, which
 * a delivery updates. Deleting one would delete its purchase orders and
 * raw materials too (their foreign keys cascade), so
 * Admin\SupplierController::destroy() refuses while it has any.
 */
class Supplier extends Model
{
    protected $primaryKey = 'supplier_id';

    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address'
    ];

    public function rawMaterials()
    {
        return $this->hasMany(RawMaterial::class, 'supplier_id', 'supplier_id');
    }

    public function equipment()
    {
        return $this->hasMany(Equipment::class, 'supplier_id', 'supplier_id');
    }
}
