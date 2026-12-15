<?php

namespace App\Console\Commands;

use App\Models\PurchaseOrder;
use App\Notifications\PurchaseOrderOverdue;
use App\Support\Notifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Tells staff and admins about purchase orders past their expected delivery
 * date that haven't fully arrived.
 *
 * A PO counts when it is sent, confirmed or partially delivered
 * (PurchaseOrder::AWAITING_DELIVERY) and its expected date is before today.
 * Each gets one PurchaseOrderOverdue in the bell (Support\Notifier) for its
 * expected date. overdue_notified_for keeps the date it was flagged for, so
 * later runs skip it, even once everyone has deleted the notice. If the date
 * is moved, the PO is flagged again when the new one passes.
 *
 * Scheduled daily at 07:00 in bootstrap/app.php. The app's clock is UTC, so
 * that is 3:00 PM in Manila. To run it by hand:
 * `php artisan notifications:check-overdue-pos`
 */
class CheckOverduePurchaseOrders extends Command
{
    protected $signature = 'notifications:check-overdue-pos';

    protected $description = 'Notify staff and admins about purchase orders past their expected delivery date.';

    public function handle(): int
    {
        $overdue = PurchaseOrder::with('supplier')
            // A partial delivery still leaves the rest late.
            ->whereIn('status', PurchaseOrder::AWAITING_DELIVERY)
            ->whereNotNull('expected_delivery_date')
            ->whereDate('expected_delivery_date', '<', now()->toDateString())
            ->get();

        $sent = 0;

        foreach ($overdue as $po) {
            $expected = Carbon::parse($po->expected_delivery_date)->toDateString();

            // Flagged for this date already. Kept on the PO, not read from
            // the bells, so a deleted notice doesn't bring it back.
            if ($po->overdue_notified_for?->toDateString() === $expected) {
                continue;
            }

            Notifier::staffAndAdmins(new PurchaseOrderOverdue($po));

            // Without touching updated_at, which the PO page shows as the
            // time of its last status change.
            PurchaseOrder::withoutTimestamps(fn () => $po->update(['overdue_notified_for' => $expected]));
            $sent++;
        }

        $this->info("Overdue PO check complete. {$sent} purchase order(s) flagged.");

        return self::SUCCESS;
    }
}
