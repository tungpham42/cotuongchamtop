<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Amount and payment date belong to each payout, not to the shareholder.
 * shareholder_payments already has both columns. This is a separate migration
 * so it also works where the first one has already run.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Don't lose values typed on a shareholder that has no payout record yet.
        $orphans = DB::table('shareholders')
            ->whereNotIn('id', DB::table('shareholder_payments')->select('shareholder_id'))
            ->get();

        foreach ($orphans as $row) {
            DB::table('shareholder_payments')->insert([
                'shareholder_id' => $row->id,
                'amount' => $row->amount,
                'bank_name' => $row->bank_name,
                'bank_bin' => $row->bank_bin,
                'bank_account' => $row->bank_account,
                'status' => $row->paid_at ? 'paid' : 'pending',
                'paid_at' => $row->paid_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('shareholders', function (Blueprint $table) {
            $table->dropColumn(['amount', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::table('shareholders', function (Blueprint $table) {
            $table->unsignedBigInteger('amount')->default(0);
            $table->dateTime('paid_at')->nullable();
        });
    }
};
