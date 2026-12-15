<?php

namespace App\Console\Commands;

use App\Notifications\OrderStatusChanged;
use App\Services\PricedOrderService;
use App\Support\Notifier;
use Illuminate\Console\Command;

/**
 * Cancel orders whose final price was set but never checked out or declined
 * before their checkout window closed (fablab.checkout_days), and give back
 * what they held: their items and the materials reserved for them. Runs
 * nightly, after the Purchase Request sweep.
 */
class CloseUnclaimedPrices extends Command
{
    protected $signature = 'orders:close-unclaimed-prices {--dry-run : List what would close without touching anything}';

    protected $description = 'Cancel priced orders not checked out before their checkout window closed, returning their stock.';

    public function handle(PricedOrderService $priced): int
    {
        $lapsed = $priced->lapsed();

        if ($lapsed->isEmpty()) {
            $this->info('No checkout windows have lapsed.');

            return self::SUCCESS;
        }

        $closed = 0;

        foreach ($lapsed as $order) {
            $deadline = $order->checkout_deadline->format('j M Y');

            if ($this->option('dry-run')) {
                $this->line("Would close {$order->order_number} (checkout window closed {$deadline}).");

                continue;
            }

            if ($priced->release($order, $priced->lapsedReason($order))) {
                Notifier::customer($order->user, new OrderStatusChanged($order, 'price_set', 'cancelled'));
                $this->line("Closed {$order->order_number} (checkout window closed {$deadline}).");
                $closed++;
            }
        }

        $this->info($this->option('dry-run')
            ? "Dry run complete. {$lapsed->count()} order(s) would close."
            : "Checkout sweep complete. {$closed} order(s) closed.");

        return self::SUCCESS;
    }
}
