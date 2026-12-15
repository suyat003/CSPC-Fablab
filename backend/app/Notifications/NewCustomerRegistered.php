<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Tells staff and admins that a new customer account has been made.
 *
 * Sent by Auth\AuthController::handleGoogleCallback() when someone signs
 * in with Google for the first time, which is how customer accounts are
 * made. Goes to every active staff member and admin with notifications on
 * (Notifier::staffAndAdmins()). Bell only (the database channel): an
 * admin's link opens the Users page searched to this customer, and a staff
 * member's opens their dashboard, since staff have no user list.
 */
class NewCustomerRegistered extends Notification
{
    public function __construct(public User $customer) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        // Paths, not whole URLs: see Notifier::link(). The admin's opens the
        // user list on this customer; staff have no user list.
        $url = ($notifiable->role ?? 'staff') === 'admin'
            ? route('admin.users.index', ['search' => $this->customer->email], false)
            : route('staff.dashboard', [], false);

        return [
            'category' => 'user',
            'icon' => 'bi-person-plus',
            'title' => 'New customer registered',
            'body' => ($this->customer->fullname ?: 'A new customer') . " ({$this->customer->email}) just signed up.",
            'url' => $url,
        ];
    }
}
