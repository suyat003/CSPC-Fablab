<?php

namespace App\Notifications;

use App\Support\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins that an item has run out.
 *
 * Observers\StockLevelObserver sends it when the stock of a product, a
 * size-and-colour cell (ProductVariant), a raw material or a texture goes
 * from above zero to zero or below; for that move it is sent instead of
 * LowStockAlert. Goes to every active staff member and admin with
 * notifications on (Notifier::staffAndAdmins()). Bell only (the database
 * channel), linking to the inventory page; unread ones also show in the
 * stock banner on admin and staff pages (Support\StockAlerts).
 */
class OutOfStockAlert extends Notification
{
    /** @param Model $item a product, a size-and-colour cell (ProductVariant), a raw material or a texture */
    public function __construct(public Model $item) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $type = strtolower($this->item->stockItemType());

        return [
            'category' => 'stock',
            'icon' => 'bi-x-octagon',
            'title' => "Out of stock: {$this->item->name}",
            'body' => "{$this->item->name} has run out. Restock this {$type} to keep it available.",
            'url' => Notifier::routeFor($notifiable, 'inventory.index'),
            'item_type' => $this->item->stockItemType(),
            'item_id' => $this->item->getKey(),
        ];
    }
}
