<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * The expected delivery date a purchase order was flagged overdue for
     * (notifications:check-overdue-pos). The check used to look for an
     * overdue notice in anyone's bell, so once everyone had deleted theirs
     * the PO was flagged again the next morning. Now a PO is flagged once for
     * each expected date, and again only if the date is moved and the new
     * one passes too.
     *
     * A PO with an overdue notice still in someone's bell is marked for the
     * date it carries now, so the first check after this doesn't flag it
     * again.
     */
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->date('overdue_notified_for')->nullable()->after('expected_delivery_date');
        });

        $flagged = DB::table('notifications')
            ->where('type', \App\Notifications\PurchaseOrderOverdue::class)
            ->pluck('data')
            ->map(fn ($data) => json_decode($data, true)['purchase_order_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        DB::table('purchase_orders')
            ->whereIn('purchase_order_id', $flagged)
            ->whereNotNull('expected_delivery_date')
            ->update(['overdue_notified_for' => DB::raw('expected_delivery_date')]);
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('overdue_notified_for');
        });
    }
};
