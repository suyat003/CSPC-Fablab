<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * When an order was completed: handed over to the customer. Nothing kept
     * it before, so the dashboards went by created_at or updated_at, and
     * Today's Revenue counted only orders placed and completed on the same
     * day.
     *
     * An order already completed takes its updated_at. Completing is the last
     * step, and nothing in the app changes a completed order, so that is when
     * it was completed.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dateTime('completed_at')->nullable()->after('checked_out_at');
        });

        DB::table('orders')
            ->where('status', 'completed')
            ->update(['completed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('completed_at');
        });
    }
};
