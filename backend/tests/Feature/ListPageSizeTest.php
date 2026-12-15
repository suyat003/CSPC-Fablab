<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The lists take a page size from the address bar (per_page). Only the
 * sizes the page offers are used. These five used to take any number: a
 * huge one loads a whole table into one page, and a negative one broke the
 * query.
 */
class ListPageSizeTest extends TestCase
{
    use RefreshDatabase;

    public static function lists(): array
    {
        return [
            'admin orders' => ['admin', '/admin/orders', 'orders'],
            'staff orders' => ['staff', '/staff/orders', 'orders'],
            'admin purchase orders' => ['admin', '/admin/purchase', 'purchaseOrders'],
            'staff purchase orders' => ['staff', '/staff/purchase', 'purchaseOrders'],
            'suppliers' => ['admin', '/admin/suppliers', 'suppliers'],
        ];
    }

    #[DataProvider('lists')]
    public function test_only_the_offered_page_sizes_are_used(string $role, string $url, string $list): void
    {
        Sanctum::actingAs(User::create([
            'fullname' => ucfirst($role), 'email' => "{$role}@example.test", 'password' => 'password',
            'role' => $role, 'contact_number' => '09123456789', 'phone_verified' => true,
        ]));

        $this->get("{$url}?per_page=50")->assertOk()
            ->assertViewHas($list, fn ($page) => $page->perPage() === 50);

        foreach (['100000', '-5', '0', 'abc'] as $size) {
            $this->get("{$url}?per_page={$size}")->assertOk()
                ->assertViewHas($list, fn ($page) => $page->perPage() === 10);
        }
    }
}
