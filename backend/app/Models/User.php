<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * One account, and its `role`: customer, staff or admin. Table users.
 *
 * Everyone signs in with Google (Auth\AuthController), with no password.
 * The first sign-in makes a customer account; an admin gives the staff and
 * admin roles on the Users page or with `php artisan users:create`.
 * homeRoute() is where each role lands, and the `role:` middleware keeps
 * each role to its own pages. A disabled account (`status`) cannot sign
 * in, and one with neither its email nor its phone verified is held at
 * the code page (the verified.account middleware).
 *
 * Notifications arrive on the bell (the database channel), which the
 * Settings switch notifications_enabled turns off. A customer can also
 * get order updates by email and SMS, as they chose for the order (see
 * Notifications\Concerns\FollowsUpdateChoice); an SMS goes to
 * contact_number through Channels\SmsChannel. degree, year, section and
 * gender are optional fields on a customer's profile.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, \Laravel\Sanctum\HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'fullname',
        'email',
        'password',
        'role',
        'address',
        'contact_number',
        // Google sign-up mass-assigns this; without it here the value was
        // silently dropped and those accounts never read as email-verified.
        'email_verified_at',
        'phone_verified',
        'phone_verification_code',
        'degree',
        'year',
        'section',
        'gender',
        'photo',
        'status',
        'notifications_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notifications_enabled' => 'boolean',
        ];
    }

    /**
     * The named route this user lands on after signing in, and the one they're
     * sent back to if they wander into an area their role can't reach.
     */
    public function homeRoute(): string
    {
        return match ($this->role) {
            'admin' => 'admin.dashboard',
            'staff' => 'staff.dashboard',
            default => 'customer.shop',
        };
    }

    /**
     * Where a notification sent over SmsChannel goes: the number on the
     * account, verified or not. Order texts go only to customers who ticked
     * SMS at checkout, and the box shows them this number.
     */
    public function routeNotificationForSms(): ?string
    {
        return filled($this->contact_number) ? $this->contact_number : null;
    }

    /**
     * Get the orders for the user.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the customized designs created by the user.
     */
    public function customDesigns()
    {
        return $this->hasMany(CustomDesign::class);
    }
}
