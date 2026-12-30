<?php

namespace App\Services;

use App\Models\PayosPayment;
use App\Models\Shareholder;
use App\Models\ShareholderPaymentIncome;

/**
 * A payout is a percentage of one paid PayOS order.
 * A shareholder takes from each order only once, and pending and paid payouts
 * together may not take more than 100% of any order.
 */
class ShareholderPayoutCalculator
{
    private const MIN_AMOUNT = 1000;

    private const MAX_AMOUNT = 999999999999;

    /**
     * "income" is the row to link to the payout.
     *
     * @return array{order_code: int, revenue: int, amount: int, available: float, error: ?string, income: array}
     */
    public function quote(Shareholder $shareholder, PayosPayment $order, float $percentage): array
    {
        // Hundredths of a percent as integers, so float rounding can't break the 100% limit.
        $points = (int) round($percentage * 100);
        $available = 10000 - $this->takenPoints($order);
        $revenue = (int) $order->amount;
        $amount = intdiv($revenue * $points, 10000); // rounded down to whole đồng

        $taken = $order->shares()
            ->whereHas('payment', fn ($payment) => $payment->where('shareholder_id', $shareholder->id))
            ->exists();

        $error = match (true) {
            $taken => 'Cổ đông này đã được chia giao dịch PayOS này.',
            $points > $available => 'Vượt quá 100%: giao dịch này chỉ còn ' . max($available, 0) / 100 . '% chưa chia.',
            $amount < self::MIN_AMOUNT => 'Số tiền chi phải từ 1.000 ₫. Kiểm tra lại giao dịch và tỷ lệ.',
            $amount > self::MAX_AMOUNT => 'Số tiền chi vượt giới hạn của VietQR.',
            default => null,
        };

        return [
            'order_code' => (int) $order->order_code,
            'revenue' => $revenue,
            'amount' => $amount,
            'available' => max($available, 0) / 100,
            'error' => $error,
            'income' => [
                'payos_payment_id' => $order->id,
                'order_code' => $order->order_code,
                'income_amount' => $revenue,
                'share_amount' => $amount,
                'paid_at' => $order->paid_at,
            ],
        ];
    }

    /** The share of this order already given away. */
    private function takenPoints(PayosPayment $order): int
    {
        $taken = ShareholderPaymentIncome::query()
            ->join('shareholder_payments', 'shareholder_payments.id', '=', 'shareholder_payment_incomes.shareholder_payment_id')
            ->where('shareholder_payment_incomes.payos_payment_id', $order->id)
            ->sum('shareholder_payments.percentage');

        return (int) round((float) $taken * 100);
    }
}
