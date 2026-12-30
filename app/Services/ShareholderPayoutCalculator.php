<?php

namespace App\Services;

use App\Models\PayosPayment;
use App\Models\Shareholder;
use App\Models\ShareholderPaymentIncome;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * A payout is a percentage of individual PayOS orders paid in a period.
 * A shareholder takes from each order only once, and pending and paid payouts
 * together may not take more than 100% of any order.
 */
class ShareholderPayoutCalculator
{
    private const MIN_AMOUNT = 1000;

    private const MAX_AMOUNT = 999999999999;

    /**
     * "incomes" holds the rows to link to the payout; its amount is the sum of their shares.
     * "skipped" counts the orders of the period this shareholder already took from.
     *
     * @return array{revenue: int, amount: int, available: float, count: int, skipped: int, error: ?string, incomes: array<int, array>}
     */
    public function quote(Shareholder $shareholder, Carbon $from, Carbon $to, float $percentage): array
    {
        // Hundredths of a percent as integers, so float rounding can't break the 100% limit.
        $points = (int) round($percentage * 100);

        $inPeriod = PayosPayment::where('status', PayosPayment::STATUS_PAID)->whereBetween('paid_at', [$from, $to]);
        $open = (clone $inPeriod)->whereDoesntHave('shares', fn (Builder $share) => $share
            ->whereHas('payment', fn (Builder $payment) => $payment->where('shareholder_id', $shareholder->id)));

        $available = 10000 - $this->takenPoints($open);

        $incomes = (clone $open)->orderBy('paid_at')->orderBy('id')->toBase()
            ->get(['id', 'order_code', 'amount', 'paid_at'])
            ->map(fn ($income) => [
                'payos_payment_id' => $income->id,
                'order_code' => $income->order_code,
                'income_amount' => (int) $income->amount,
                'share_amount' => intdiv((int) $income->amount * $points, 10000), // rounded down to whole đồng
                'paid_at' => $income->paid_at,
            ]);

        $skipped = $inPeriod->count() - $incomes->count();
        $amount = (int) $incomes->sum('share_amount');

        $error = match (true) {
            $incomes->isEmpty() => $skipped
                ? 'Cổ đông này đã được chia toàn bộ giao dịch PayOS trong kỳ.'
                : 'Kỳ này không có giao dịch PayOS đã thanh toán.',
            $points > $available => 'Vượt quá 100%: có giao dịch trong kỳ chỉ còn ' . max($available, 0) / 100 . '% chưa chia.',
            $amount < self::MIN_AMOUNT => 'Số tiền chi phải từ 1.000 ₫. Kiểm tra lại kỳ doanh thu và tỷ lệ.',
            $amount > self::MAX_AMOUNT => 'Số tiền chi vượt giới hạn của VietQR.',
            default => null,
        };

        return [
            'revenue' => (int) $incomes->sum('income_amount'),
            'amount' => $amount,
            'available' => max($available, 0) / 100,
            'count' => $incomes->count(),
            'skipped' => $skipped,
            'error' => $error,
            'incomes' => $incomes->all(),
        ];
    }

    /** The highest share already given away on any one of these orders. */
    private function takenPoints(Builder $orders): int
    {
        $taken = ShareholderPaymentIncome::query()
            ->join('shareholder_payments', 'shareholder_payments.id', '=', 'shareholder_payment_incomes.shareholder_payment_id')
            ->whereIn('shareholder_payment_incomes.payos_payment_id', (clone $orders)->select('payos_payments.id'))
            ->groupBy('shareholder_payment_incomes.payos_payment_id')
            ->selectRaw('SUM(shareholder_payments.percentage) as taken')
            ->toBase()
            ->get()
            ->max('taken');

        return (int) round((float) $taken * 100);
    }
}
