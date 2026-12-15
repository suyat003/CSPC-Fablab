<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One delivery against a purchase order: who received it, when (created_at),
 * a note, and per line how much came at what unit price. A PO can take
 * several (PurchaseOrderReceiving).
 */
class PurchaseOrderDelivery extends Model
{
    protected $primaryKey = 'purchase_order_delivery_id';

    protected $fillable = [
        'purchase_order_id',
        'received_by',
        'note',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderDeliveryItem::class, 'purchase_order_delivery_id');
    }

    /** What this delivery cost: each line's quantity at the price paid. */
    public function value(): float
    {
        return (float) $this->items->sum(fn (PurchaseOrderDeliveryItem $line) => $line->quantity * $line->unit_cost);
    }
}
