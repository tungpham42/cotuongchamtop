<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shareholder_payment_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_payment_id')->constrained()->cascadeOnDelete();
            // Nullable: deleting a user removes their PayOS orders, but payout history must stay.
            $table->foreignId('payos_payment_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot of the order, readable even after it is gone.
            $table->unsignedBigInteger('order_code');
            $table->unsignedBigInteger('income_amount');
            $table->unsignedBigInteger('share_amount');
            $table->dateTime('paid_at');
            $table->unique(['shareholder_payment_id', 'payos_payment_id'], 'sp_income_unique');
        });

        $this->linkExistingPayouts();
    }

    public function down(): void
    {
        Schema::dropIfExists('shareholder_payment_incomes');
    }

    /**
     * Links payouts made before this table existed to the orders of their period.
     * Plain-amount payouts (no percentage) have no period, so they stay unlinked.
     */
    private function linkExistingPayouts(): void
    {
        foreach (DB::table('shareholder_payments')->whereNotNull('percentage')->orderBy('id')->get() as $payout) {
            $incomes = DB::table('payos_payments')
                ->where('status', 'paid')
                ->whereBetween('paid_at', [
                    substr($payout->period_from, 0, 10) . ' 00:00:00',
                    substr($payout->period_to, 0, 10) . ' 23:59:59',
                ])
                // Only orders already recorded as paid when the payout was created.
                ->where('updated_at', '<=', $payout->created_at)
                ->orderBy('paid_at')->orderBy('id')
                ->get();

            $points = (int) round($payout->percentage * 100);
            $rows = $incomes->map(fn ($income) => [
                'shareholder_payment_id' => $payout->id,
                'payos_payment_id' => $income->id,
                'order_code' => $income->order_code,
                'income_amount' => $income->amount,
                'share_amount' => intdiv($income->amount * $points, 10000),
                'paid_at' => $income->paid_at,
            ])->all();

            // Put the rounding difference on the last order, so the shares add up to the payout.
            if ($rows && (int) $incomes->sum('amount') === (int) $payout->revenue_base) {
                $rows[count($rows) - 1]['share_amount'] += $payout->amount - array_sum(array_column($rows, 'share_amount'));
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('shareholder_payment_incomes')->insert($chunk);
            }
        }
    }
};
