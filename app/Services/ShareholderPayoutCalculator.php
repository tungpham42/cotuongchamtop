<?php

namespace App\Services;

use App\Models\ShareholderPayment;
use Carbon\Carbon;

/**
 * A payout is a percentage of the PayOS revenue of a period.
 * On any single day, pending and paid payouts together may not take more than 100%.
 */
class ShareholderPayoutCalculator
{
    private const MIN_AMOUNT = 1000;

    private const MAX_AMOUNT = 999999999999;

    public function __construct(private FinanceReportService $finance)
    {
    }

    /** @return array{revenue: int, amount: int, available: float, error: ?string} */
    public function quote(Carbon $from, Carbon $to, float $percentage): array
    {
        // Hundredths of a percent as integers, so float rounding can't break the 100% limit.
        $points = (int) round($percentage * 100);
        $available = 10000 - $this->takenPoints($from, $to);
        $revenue = $this->finance->revenue($from, $to);
        $amount = intdiv($revenue * $points, 10000); // rounded down to whole đồng

        $error = match (true) {
            $points > $available => 'Vượt quá 100%: kỳ này chỉ còn ' . max($available, 0) / 100 . '% chưa chia.',
            $amount < self::MIN_AMOUNT => 'Số tiền chi phải từ 1.000 ₫. Kiểm tra lại kỳ doanh thu và tỷ lệ.',
            $amount > self::MAX_AMOUNT => 'Số tiền chi vượt giới hạn của VietQR.',
            default => null,
        };

        return ['revenue' => $revenue, 'amount' => $amount, 'available' => max($available, 0) / 100, 'error' => $error];
    }

    /** The highest share already given away on any one day of the period. */
    private function takenPoints(Carbon $from, Carbon $to): int
    {
        $overlapping = ShareholderPayment::whereNotNull('percentage')
            ->whereDate('period_from', '<=', $to->toDateString())
            ->whereDate('period_to', '>=', $from->toDateString())
            ->get(['percentage', 'period_from', 'period_to']);

        // The total only rises on a day where a period starts, so checking those days is enough.
        return (int) $overlapping
            ->map(fn ($payment) => max($payment->period_from->toDateString(), $from->toDateString()))
            ->unique()
            ->map(fn (string $day) => $overlapping
                ->filter(fn ($p) => $p->period_from->toDateString() <= $day && $p->period_to->toDateString() >= $day)
                ->sum(fn ($p) => (int) round($p->percentage * 100)))
            ->max();
    }
}
