<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** How much of one PO line a delivery brought, and the unit price paid. */
class PurchaseOrderDeliveryItem extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'purchase_order_delivery_item_id';

    protected $fillable = [
        'purchase_order_delivery_id',
        'purchase_order_item_id',
        'quantity',
        'unit_cost',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_cost' => 'float',
    ];

    public function delivery()
    {
        return $this->belongsTo(PurchaseOrderDelivery::class, 'purchase_order_delivery_id');
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }
}
