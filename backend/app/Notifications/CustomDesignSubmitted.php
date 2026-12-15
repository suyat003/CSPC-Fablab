<?php

namespace App\Notifications;

use App\Models\CustomDesign;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins that a customer has saved a new design.
 *
 * Sent the first time a design is saved, from the studio's Save
 * (Customer\CustomizeController::save()) or Add to Cart
 * (Customer\CartController::add()); later edits to it send nothing. Goes
 * to every active staff member and admin with notifications on
 * (Notifier::staffAndAdmins()). Bell only (the database channel), linking
 * to the reader's dashboard.
 */
class CustomDesignSubmitted extends Notification
{
    public function __construct(public CustomDesign $design) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $customer = $this->design->user->fullname ?? 'A customer';
        $product = $this->design->product->name ?? 'a product';
        $url = \App\Support\Notifier::routeFor($notifiable, 'dashboard');

        return [
            'category' => 'design',
            'icon' => 'bi-palette',
            'title' => 'New custom design',
            'body' => "{$customer} created a custom design for {$product}.",
            'url' => $url,
            'custom_design_id' => $this->design->custom_design_id,
        ];
    }
}
