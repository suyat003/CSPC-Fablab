<?php

namespace App\Console\Commands;

use App\Services\PurchaseRequestService;
use Illuminate\Console\Command;

/**
 * Cancels orders placed on a Purchase Request whose PR number never came in
 * before the deadline, and gives back their stock.
 *
 * Each order's deadline is set at checkout, `fablab.pr_deadline_days` days
 * ahead (7 by default). Services\PurchaseRequestService finds the lapsed
 * orders and closes each one, as it does for an admin closing one by hand
 * (Admin\OrderController::closePurchaseRequest()): its products go back
 * into stock, its materials too if any were reserved, and the customer is
 * notified.
 *
 * Scheduled daily at 00:15 in bootstrap/app.php (UTC, so 8:15 AM in
 * Manila). To run it by hand: `php artisan orders:close-expired-prs`; add
 * `--dry-run` to list what would close without changing anything.
 */
class CloseExpiredPurchaseRequests extends Command
{
    protected $signature = 'orders:close-expired-prs {--dry-run : List what would close without touching anything}';

    protected $description = 'Close orders whose Purchase Request window ran out with no PR number, returning their stock.';

    public function handle(PurchaseRequestService $purchaseRequests): int
    {
        $lapsed = $purchaseRequests->lapsed();

        if ($lapsed->isEmpty()) {
            $this->info('No Purchase Request windows have lapsed.');

            return self::SUCCESS;
        }

        $closed = 0;

        foreach ($lapsed as $order) {
            $deadline = $order->pr_deadline->format('j M Y');

            if ($this->option('dry-run')) {
                $this->line("Would close {$order->order_number} (window closed {$deadline}).");

                continue;
            }

            if ($purchaseRequests->close($order, $purchaseRequests->lapsedReason($order))) {
                $this->line("Closed {$order->order_number} (window closed {$deadline}).");
                $closed++;
            }
        }

        $this->info($this->option('dry-run')
            ? "Dry run complete. {$lapsed->count()} order(s) would close."
            : "Purchase Request sweep complete. {$closed} order(s) closed.");

        return self::SUCCESS;
    }
}
