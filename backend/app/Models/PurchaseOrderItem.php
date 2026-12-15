<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line of a purchase order: how much of one item, at what unit cost.
 *
 * Table purchase_order_items, with no timestamps. The item is a product
 * (with the size-and-colour cell to restock, where it has them), a raw
 * material or a texture; itemName() and unit() read whichever is set.
 * quantity is what was ordered; what has arrived is in deliveryItems(),
 * added up by PurchaseOrder::receivedQuantities(). When a delivery comes
 * in at another price, `cost` becomes the price paid
 * (Services\PurchaseOrderReceiving).
 */
class PurchaseOrderItem extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'purchase_order_item_id';

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'product_variant_id',
        'raw_material_id',
        'texture_id',
        'quantity',
        'cost'
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** The size-and-colour cell a delivery of this line restocks. */
    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'product_variant_id');
    }

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }

    public function texture()
    {
        return $this->belongsTo(Texture::class, 'texture_id', 'texture_id');
    }

    /** What the deliveries brought of this line. */
    public function deliveryItems()
    {
        return $this->hasMany(PurchaseOrderDeliveryItem::class, 'purchase_order_item_id');
    }

    /** The name the PO pages show: the product, material or texture. */
    public function itemName(): string
    {
        return $this->product?->name ?? $this->rawMaterial?->name ?? $this->texture?->name ?? 'Item deleted';
    }

    public function unit(): ?string
    {
        return $this->product?->unit ?? $this->rawMaterial?->unit ?? $this->texture?->unit;
    }

    /** Products are counted whole; materials and textures can come in fractions. */
    public function countsWhole(): bool
    {
        return $this->product_id !== null;
    }
}
