<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nullable: payouts made before this change were typed in as plain amounts.
        Schema::table('shareholder_payments', function (Blueprint $table) {
            $table->decimal('percentage', 5, 2)->nullable()->after('amount');
            $table->date('period_from')->nullable()->after('percentage');
            $table->date('period_to')->nullable()->after('period_from');
            // Snapshot of the revenue the percentage was applied to.
            $table->unsignedBigInteger('revenue_base')->nullable()->after('period_to');
        });
    }

    public function down(): void
    {
        Schema::table('shareholder_payments', function (Blueprint $table) {
            $table->dropColumn(['percentage', 'period_from', 'period_to', 'revenue_base']);
        });
    }
};
