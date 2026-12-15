<?php

namespace App\Notifications;

use App\Support\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins that an item has dropped to its low-stock line.
 *
 * Observers\StockLevelObserver sends it when the stock of a product, a
 * size-and-colour cell (ProductVariant), a raw material or a texture falls
 * to or below its threshold from above it, not on every move below the
 * line; a fall to zero sends OutOfStockAlert instead. The monthly
 * stock:retune-thresholds also sends it for an item its new threshold has
 * just put at or under the line. Goes to every active staff member and
 * admin with notifications on (Notifier::staffAndAdmins()). Bell only (the
 * database channel), linking to the inventory page; unread ones also show
 * in the stock banner on admin and staff pages (Support\StockAlerts).
 */
class LowStockAlert extends Notification
{
    /** @param Model $item a product, a size-and-colour cell (ProductVariant), a raw material or a texture */
    public function __construct(public Model $item) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $stock = rtrim(rtrim(number_format($this->item->currentStock(), 4, '.', ''), '0'), '.');
        $threshold = (float) $this->item->stockThreshold();
        $threshold = rtrim(rtrim(number_format($threshold, 4, '.', ''), '0'), '.');

        return [
            'category' => 'stock',
            'icon' => 'bi-exclamation-triangle',
            'title' => "Low stock: {$this->item->name}",
            'body' => "Only {$stock} {$this->item->stockUnit()} left (threshold {$threshold}).",
            'url' => Notifier::routeFor($notifiable, 'inventory.index'),
            'item_type' => $this->item->stockItemType(),
            'item_id' => $this->item->getKey(),
        ];
    }
}
