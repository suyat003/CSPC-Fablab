<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Purchase orders can arrive in parts (ICTU suggestions #6). Each
     * delivery records who received it, a note, and per line how much came
     * at what unit price. A PO is partially_delivered until every line is in,
     * then delivered. closed_note says why one was finished short: the rest
     * was never coming.
     */
    public function up(): void
    {
        Schema::create('purchase_order_deliveries', function (Blueprint $table) {
            $table->id('purchase_order_delivery_id');
            $table->foreignId('purchase_order_id')->constrained('purchase_orders', 'purchase_order_id')->cascadeOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            // created_at is when it was received.
            $table->timestamps();
        });

        Schema::create('purchase_order_delivery_items', function (Blueprint $table) {
            $table->id('purchase_order_delivery_item_id');
            $table->foreignId('purchase_order_delivery_id')->constrained('purchase_order_deliveries', 'purchase_order_delivery_id')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items', 'purchase_order_item_id')->cascadeOnDelete();
            // Materials and textures come in fractions (metres, litres).
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->text('closed_note')->nullable()->after('total_cost');
        });

        $this->setStatuses(['draft', 'sent', 'confirmed', 'partially_delivered', 'delivered', 'cancelled']);
    }

    public function down(): void
    {
        // Back to waiting on the supplier, as the old statuses had no word for it.
        DB::table('purchase_orders')->where('status', 'partially_delivered')->update(['status' => 'confirmed']);

        $this->setStatuses(['draft', 'sent', 'confirmed', 'delivered', 'cancelled']);

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('closed_note');
        });

        Schema::dropIfExists('purchase_order_delivery_items');
        Schema::dropIfExists('purchase_order_deliveries');
    }

    /**
     * MySQL keeps the status as an ENUM; SQLite (the tests) as a string.
     */
    private function setStatuses(array $statuses): void
    {
        if (DB::getDriverName() === 'mysql') {
            $values = implode(',', array_map(fn ($s) => "'{$s}'", $statuses));

            DB::statement("ALTER TABLE purchase_orders MODIFY status ENUM({$values}) NOT NULL DEFAULT 'draft'");

            return;
        }

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('status')->default('draft')->change();
        });
    }
};
