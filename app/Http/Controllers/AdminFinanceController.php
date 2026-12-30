<?php

namespace App\Http\Controllers;

use App\Models\PayosPayment;
use App\Models\ShareholderPayment;
use App\Services\FinanceReportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminFinanceController extends Controller
{
    public const RANGES = [
        '7d' => '7 ngày',
        '30d' => '30 ngày',
        'month' => 'Tháng này',
        'year' => 'Năm nay',
        'all' => 'Tất cả',
    ];

    public const STATUSES = [
        PayosPayment::STATUS_PAID => 'Đã thanh toán',
        PayosPayment::STATUS_PENDING => 'Chờ thanh toán',
        PayosPayment::STATUS_CANCELLED => 'Đã hủy',
        PayosPayment::STATUS_FAILED => 'Thất bại',
    ];

    /** Each sync is an API call (and maybe an email), so one click handles a small batch. */
    private const SYNC_BATCH = 20;

    public function index(Request $request, FinanceReportService $finance)
    {
        [$from, $to, $range] = $this->period($request, $finance);

        return view('admin.finance.index', [
            'from' => $from,
            'to' => $to,
            'range' => $range,
            'report' => $finance->report($from, $to),
            'breakdown' => $finance->statusBreakdown($from, $to),
            'plans' => $finance->revenueByPlan($from, $to),
            'payouts' => $finance->payouts($from, $to),
            'pendingPayouts' => (int) ShareholderPayment::where('status', ShareholderPayment::PENDING)->sum('amount'),
            'pendingCount' => PayosPayment::where('status', PayosPayment::STATUS_PENDING)->count(),
            // Underpaid orders: some money arrived, but they are not counted as revenue.
            'underpaidCount' => PayosPayment::where('status', PayosPayment::STATUS_FAILED)
                ->where('meta->reason', 'underpaid')->count(),
        ]);
    }

    /** Cash flow statement of the selected period as CSV. */
    public function export(Request $request, FinanceReportService $finance): StreamedResponse
    {
        [$from, $to] = $this->period($request, $finance);
        $report = $finance->report($from, $to);

        return $this->csv('cash-flow-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv', function ($out) use ($report) {
            fputcsv($out, ['Kỳ', 'Tiền vào', 'Tiền ra', 'Dòng tiền ròng', 'Số dư lũy kế']);
            fputcsv($out, ['Số dư đầu kỳ', '', '', '', $report['opening']]);
            foreach ($report['rows'] as $row) {
                fputcsv($out, [$row['label'], $row['in'], $row['out'], $row['net'], $row['balance']]);
            }
        });
    }

    public function transactions(Request $request)
    {
        $query = $this->filteredTransactions($request);
        $filteredTotal = (int) (clone $query)->sum('amount');
        $payments = $query->with('user')->withSum('shares', 'share_amount')->latest('id')->paginate(20)->withQueryString();

        return view('admin.finance.transactions', compact('payments', 'filteredTotal'));
    }

    public function exportTransactions(Request $request): StreamedResponse
    {
        $query = $this->filteredTransactions($request)->with('user')->withSum('shares', 'share_amount');

        return $this->csv('payos-transactions-' . now()->format('Y-m-d_His') . '.csv', function ($out) use ($query) {
            fputcsv($out, ['Mã đơn', 'Người dùng', 'Email', 'Gói', 'Số tiền', 'Trạng thái', 'Tạo lúc', 'Thanh toán lúc', 'Đã chia cổ đông']);
            $query->chunkById(1000, function ($payments) use ($out) {
                foreach ($payments as $payment) {
                    fputcsv($out, [
                        $payment->order_code,
                        $this->csvSafe($payment->user?->name),
                        $this->csvSafe($payment->user?->email),
                        $this->csvSafe($payment->meta['plan'] ?? 'standard'),
                        $payment->amount,
                        self::STATUSES[$payment->status] ?? $payment->status,
                        $payment->created_at?->format('Y-m-d H:i:s'),
                        $payment->paid_at?->format('Y-m-d H:i:s'),
                        (int) $payment->shares_sum_share_amount,
                    ]);
                }
            });
        });
    }

    public function show(PayosPayment $payment)
    {
        $payment->load('user', 'shares.payment.shareholder');

        return view('admin.finance.show', compact('payment'));
    }

    /** Asks PayOS for the real status of one order. */
    public function sync(PayosPayment $payment, PayOSController $payos)
    {
        $before = $payment->status;
        $failed = false;
        $after = $payos->syncPaymentStatus($payment, $failed)->status;

        if ($failed) {
            return back()->with('error', 'Không đối soát được với PayOS. Xem log để biết chi tiết.');
        }

        return back()->with('success', $before === $after
            ? 'Đã đối soát, trạng thái không đổi.'
            : 'Đã đối soát: ' . (self::STATUSES[$before] ?? $before) . ' → ' . (self::STATUSES[$after] ?? $after) . '.');
    }

    public function syncPending(PayOSController $payos)
    {
        $pending = PayosPayment::where('status', PayosPayment::STATUS_PENDING)
            // Least recently checked first, so repeated clicks reach every order.
            ->orderBy('updated_at')
            ->limit(self::SYNC_BATCH)
            ->get();

        $changed = $errors = 0;
        foreach ($pending as $payment) {
            $failed = false;
            $status = $payos->syncPaymentStatus($payment, $failed)->status;
            $errors += (int) $failed;
            $changed += (int) ($status !== PayosPayment::STATUS_PENDING);
            $payment->touch();
        }

        return back()->with(
            $errors ? 'error' : 'success',
            "Đã kiểm tra {$pending->count()} đơn chờ: {$changed} đơn đổi trạng thái, {$errors} lỗi."
        );
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string} start, end and the preset name */
    private function period(Request $request, FinanceReportService $finance): array
    {
        $data = $request->validate([
            'range' => ['nullable', 'in:' . implode(',', array_keys(self::RANGES)) . ',custom'],
            'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:2020-01-01'],
            'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:2100-12-31'],
        ]);

        $range = $data['range'] ?? '30d';
        $to = now()->endOfDay();

        if ($range === 'custom') {
            return [
                Carbon::parse($data['from'])->startOfDay(),
                Carbon::parse($data['to'])->endOfDay(),
                $range,
            ];
        }

        $from = match ($range) {
            '7d' => now()->subDays(6),
            'month' => now()->startOfMonth(),
            'year' => now()->startOfYear(),
            'all' => $finance->firstMovement() ?? now(),
            default => now()->subDays(29),
        };

        return [$from->startOfDay(), $to, $range];
    }

    private function filteredTransactions(Request $request): Builder
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:' . implode(',', array_keys(self::STATUSES))],
            'plan' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return PayosPayment::query()
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('order_code', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($user) => $user
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['plan'] ?? null, fn ($query, $plan) => $query->where('meta->plan', $plan))
            // Dates filter on when the order was created, so unpaid orders are included.
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $from . ' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', $to . ' 23:59:59'));
    }

    private function csv(string $filename, callable $write): StreamedResponse
    {
        return response()->streamDownload(function () use ($write) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel displays Vietnamese characters correctly
            fwrite($out, "\xEF\xBB\xBF");
            $write($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops a user name like "=HYPERLINK(...)" from running as a spreadsheet formula. */
    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}
