<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Ink by size (ICTU suggestions #5): the FabLab goes by the print's size,
     * not by how much ink the artwork really takes. So a review can work an
     * order's ink out by size, and starts there: each ink's size_coverage is
     * the share of the print area it is taken to cover, the same for every
     * design. Null keeps the built-in figure (InkChannel::DEFAULT_SIZE_COVERAGE).
     *
     * ink_basis records how a reviewed order's ink was worked out: 'size' or
     * 'measured'. Null on an order reviewed before there was a choice, which
     * was measured.
     */
    public function up(): void
    {
        Schema::table('ink_channels', function (Blueprint $table) {
            $table->decimal('size_coverage', 5, 4)->nullable()->after('ml_per_cm2');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('ink_basis', 10)->nullable()->after('estimated_total');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('ink_basis');
        });

        Schema::table('ink_channels', function (Blueprint $table) {
            $table->dropColumn('size_coverage');
        });
    }
};
