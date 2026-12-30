<?php

namespace App\Services;

use App\Models\PayosPayment;
use App\Models\ShareholderPayment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Cash flow figures for the admin Finance panel.
 *
 * Money in  = PayOS payments with status "paid", dated by paid_at.
 * Money out = confirmed shareholder payouts, dated by paid_at.
 * PayOS fees, refunds and other expenses are not recorded anywhere, so they are not included.
 */
class FinanceReportService
{
    /** Up to this many days the cash flow is shown per day, above it per month. */
    private const MAX_DAILY_DAYS = 62;

    public function report(Carbon $from, Carbon $to): array
    {
        $monthly = $from->diffInDays($to) >= self::MAX_DAILY_DAYS;
        $in = $this->dailyTotals(PayosPayment::where('status', PayosPayment::STATUS_PAID), $from, $to);
        $out = $this->dailyTotals(ShareholderPayment::paid(), $from, $to);
        $opening = $this->netBefore($from);

        $rows = $this->cashFlowRows($in, $out, $from, $to, $monthly, $opening);

        $moneyIn = (int) $in->sum('total');
        $moneyOut = (int) $out->sum('total');
        $paidCount = (int) $in->sum('count');

        // The period of the same length that ends right before this one.
        $days = (int) $from->diffInDays($to) + 1;
        $previousIn = (int) $this->dailyTotals(
            PayosPayment::where('status', PayosPayment::STATUS_PAID),
            $from->copy()->subDays($days),
            $from->copy()->subSecond()
        )->sum('total');

        return [
            'monthly' => $monthly,
            'rows' => $rows,
            'opening' => $opening,
            'closing' => $opening + $moneyIn - $moneyOut,
            'moneyIn' => $moneyIn,
            'moneyOut' => $moneyOut,
            'net' => $moneyIn - $moneyOut,
            'paidCount' => $paidCount,
            'average' => $paidCount ? (int) round($moneyIn / $paidCount) : 0,
            'previousIn' => $previousIn,
            'changePct' => $previousIn ? round(($moneyIn - $previousIn) / $previousIn * 100, 1) : null,
        ];
    }

    /** PayOS revenue in a period. Payout percentages are applied to this figure. */
    public function revenue(Carbon $from, Carbon $to): int
    {
        return (int) PayosPayment::where('status', PayosPayment::STATUS_PAID)
            ->whereBetween('paid_at', [$from, $to])
            ->sum('amount');
    }

    /** The payouts that make up "money out" for the period. */
    public function payouts(Carbon $from, Carbon $to): Collection
    {
        return ShareholderPayment::paid()->with('shareholder')
            ->whereBetween('paid_at', [$from, $to])
            ->latest('paid_at')->latest('id')
            ->get();
    }

    /**
     * What happened to the payment links created in the period, by current status.
     */
    public function statusBreakdown(Carbon $from, Carbon $to): array
    {
        $found = PayosPayment::whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $breakdown = [];
        foreach ([PayosPayment::STATUS_PAID, PayosPayment::STATUS_PENDING, PayosPayment::STATUS_CANCELLED, PayosPayment::STATUS_FAILED] as $status) {
            $breakdown[$status] = [
                'count' => (int) ($found[$status]->count ?? 0),
                'total' => (int) ($found[$status]->total ?? 0),
            ];
        }

        return $breakdown;
    }

    /** Paid revenue per plan, biggest first. The plan lives in the meta JSON. */
    public function revenueByPlan(Carbon $from, Carbon $to): Collection
    {
        $totals = [];

        PayosPayment::where('status', PayosPayment::STATUS_PAID)
            ->whereBetween('paid_at', [$from, $to])
            ->select(['id', 'amount', 'meta'])
            ->chunkById(1000, function ($payments) use (&$totals) {
                foreach ($payments as $payment) {
                    $plan = $payment->meta['plan'] ?? 'standard';
                    $totals[$plan] ??= ['plan' => $plan, 'count' => 0, 'total' => 0];
                    $totals[$plan]['count']++;
                    $totals[$plan]['total'] += (int) $payment->amount;
                }
            });

        return collect($totals)->sortByDesc('total')->values();
    }

    /** Date of the first money movement, used by the "all time" range. */
    public function firstMovement(): ?Carbon
    {
        $dates = array_filter([
            PayosPayment::where('status', PayosPayment::STATUS_PAID)->min('paid_at'),
            ShareholderPayment::paid()->min('paid_at'),
        ]);

        return $dates ? Carbon::parse(min($dates)) : null;
    }

    private function netBefore(Carbon $from): int
    {
        return (int) PayosPayment::where('status', PayosPayment::STATUS_PAID)->where('paid_at', '<', $from)->sum('amount')
            - (int) ShareholderPayment::paid()->where('paid_at', '<', $from)->sum('amount');
    }

    /** DATE() works on both MySQL and SQLite; months are rolled up in PHP. */
    private function dailyTotals($query, Carbon $from, Carbon $to): Collection
    {
        return $query->whereBetween('paid_at', [$from, $to])
            ->selectRaw('DATE(paid_at) as day, COUNT(*) as count, SUM(amount) as total')
            ->groupByRaw('DATE(paid_at)')
            ->toBase()
            ->get();
    }

    private function cashFlowRows(Collection $in, Collection $out, Carbon $from, Carbon $to, bool $monthly, int $balance): array
    {
        $format = $monthly ? 'Y-m' : 'Y-m-d';
        $sum = fn (Collection $days) => $days
            ->groupBy(fn ($row) => Carbon::parse($row->day)->format($format))
            ->map(fn (Collection $group) => (int) $group->sum('total'));
        $inByPeriod = $sum($in);
        $outByPeriod = $sum($out);

        $rows = [];
        $cursor = $monthly ? $from->copy()->startOfMonth() : $from->copy()->startOfDay();

        while ($cursor <= $to) {
            $key = $cursor->format($format);
            $moneyIn = $inByPeriod[$key] ?? 0;
            $moneyOut = $outByPeriod[$key] ?? 0;
            $balance += $moneyIn - $moneyOut;

            $rows[] = [
                'label' => $cursor->format($monthly ? 'm/Y' : 'd/m'),
                'in' => $moneyIn,
                'out' => $moneyOut,
                'net' => $moneyIn - $moneyOut,
                'balance' => $balance,
            ];

            $monthly ? $cursor->addMonthNoOverflow() : $cursor->addDay();
        }

        return $rows;
    }
}
