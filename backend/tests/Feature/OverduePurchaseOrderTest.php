<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\PurchaseOrderOverdue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * notifications:check-overdue-pos tells staff and admins about a purchase
 * order still waiting on its supplier after its expected delivery date. The
 * notice says the status the way the PO page does. A PO is flagged once for
 * each expected date, kept on the PO itself (overdue_notified_for), so it
 * stays flagged once everyone deletes the notice, and is flagged again only
 * when its date is moved and the new one passes.
 */
class OverduePurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-06 07:00:00');

        $this->staff = User::create([
            'fullname' => 'Staff', 'email' => 's@example.test', 'password' => 'password',
            'role' => 'staff', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
        $this->supplier = Supplier::create(['name' => 'Acme', 'email' => 'acme@example.test']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_notice_says_the_status_in_words(): void
    {
        $po = $this->purchaseOrder('partially_delivered', expected: '2026-12-05');

        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        $notice = $this->staff->notifications()->sole();
        $this->assertSame("PO {$po->po_number} overdue", $notice->data['title']);
        $this->assertSame('Expected Dec 5, 2026 — still Partially Delivered.', $notice->data['body']);
    }

    public function test_a_po_is_flagged_once_for_its_expected_date(): void
    {
        $po = $this->purchaseOrder('confirmed', expected: '2026-12-05');

        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();
        Carbon::setTestNow('2026-12-07 07:00:00');
        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        $this->assertSame(1, $this->staff->notifications()->count());

        $po->refresh();
        $this->assertSame('2026-12-05', $po->overdue_notified_for?->toDateString());
        $this->assertSame('2026-12-01 09:00:00', $po->updated_at->toDateTimeString(),
            'the PO page shows updated_at as the last status change, so flagging leaves it');
    }

    public function test_deleting_the_notice_does_not_bring_it_back(): void
    {
        $this->purchaseOrder('sent', expected: '2026-12-05');

        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();
        $this->staff->notifications()->delete();

        Carbon::setTestNow('2026-12-07 07:00:00');
        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        $this->assertSame(0, $this->staff->notifications()->count());
    }

    public function test_a_new_expected_date_is_flagged_once_it_passes(): void
    {
        $po = $this->purchaseOrder('confirmed', expected: '2026-12-05');
        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        // The supplier now promises the 8th.
        $po->update(['expected_delivery_date' => '2026-12-08']);

        Carbon::setTestNow('2026-12-08 07:00:00');
        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();
        $this->assertSame(1, $this->staff->notifications()->count(), 'the 8th has not passed yet');

        Carbon::setTestNow('2026-12-09 07:00:00');
        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        $this->assertSame(2, $this->staff->notifications()->count());
        $this->assertSame('2026-12-08', $po->refresh()->overdue_notified_for?->toDateString());
    }

    public function test_a_po_flagged_before_the_column_is_not_flagged_again(): void
    {
        $po = $this->purchaseOrder('confirmed', expected: '2026-12-05');
        $later = $this->purchaseOrder('confirmed', expected: '2026-12-04');

        // The old check left only this behind.
        $this->staff->notify(new PurchaseOrderOverdue($po));

        $migration = require database_path('migrations/2026_12_06_100002_add_overdue_notified_for_to_purchase_orders_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame('2026-12-05', $po->refresh()->overdue_notified_for?->toDateString());
        $this->assertNull($later->refresh()->overdue_notified_for);

        $this->artisan('notifications:check-overdue-pos')->assertSuccessful();

        // Only the PO never flagged before.
        $this->assertSame(2, $this->staff->notifications()->count());
        $this->assertSame(1, $this->staff->notifications()->where('data->purchase_order_id', $later->purchase_order_id)->count());
    }

    /** A PO whose status last changed on Dec 1. */
    private function purchaseOrder(string $status, string $expected): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'po_number' => 'PO-TEST-' . strtoupper(uniqid()), 'supplier_id' => $this->supplier->supplier_id,
            'status' => $status, 'total_cost' => 100, 'created_by' => $this->staff->id,
            'expected_delivery_date' => $expected,
        ]);

        $po->updated_at = '2026-12-01 09:00:00';
        $po->save();

        return $po;
    }
}
