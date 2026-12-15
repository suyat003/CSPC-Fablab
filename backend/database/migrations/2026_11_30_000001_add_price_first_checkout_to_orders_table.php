<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * FabLab sets the final price before the customer checks out (ICTU
     * suggestions #11). An order submitted from the cart now waits as
     * `pending` for the admin's price, then as `price_set` for the customer
     * to check out (PAXS or a Purchase Request) or decline, within
     * fablab.checkout_days.
     *
     * price_first marks those orders. An order placed before this chose how
     * to pay at checkout, and keeps the old path: review approves it.
     * checkout_deadline is when an unanswered price lapses, and
     * checked_out_at when the customer chose how to pay.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('price_first')->default(false)->after('status');
            $table->dateTime('checkout_deadline')->nullable()->after('pr_deadline');
            $table->dateTime('checked_out_at')->nullable()->after('checkout_deadline');
        });

        $this->setStatuses([
            'pending',
            'price_set',
            'awaiting_pr',
            'approved',
            'paid',
            'processing',
            'ready_for_pickup',
            'for_delivery',
            'completed',
            'cancelled',
        ]);
    }

    public function down(): void
    {
        // A price waiting on the customer goes back to waiting on review.
        DB::table('orders')->where('status', 'price_set')->update(['status' => 'pending']);

        $this->setStatuses([
            'pending',
            'awaiting_pr',
            'approved',
            'paid',
            'processing',
            'ready_for_pickup',
            'for_delivery',
            'completed',
            'cancelled',
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['price_first', 'checkout_deadline', 'checked_out_at']);
        });
    }

    /**
     * Rewrite the status column's allowed values. See the PR-flow migration
     * for why MySQL gets an ENUM and SQLite a plain string.
     */
    private function setStatuses(array $statuses): void
    {
        if (DB::getDriverName() === 'mysql') {
            $values = implode(',', array_map(fn ($s) => "'{$s}'", $statuses));

            DB::statement("ALTER TABLE orders MODIFY status ENUM({$values}) NOT NULL DEFAULT 'pending'");

            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
        });
    }
};
