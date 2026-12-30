<?php

namespace App\Http\Controllers;

use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentIncome;
use App\Services\ShareholderPaymentNotifier;
use App\Services\ShareholderPayoutCalculator;
use App\Services\VietQrService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AdminShareholderPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = ShareholderPayment::with('shareholder')->withCount('incomes')->latest('id')->paginate(20);
        $totalPaid = ShareholderPayment::paid()->sum('amount');
        $shareholders = Shareholder::orderBy('name')->get();
        $selected = (int) old('shareholder_id', $request->query('shareholder'));

        return view('admin.shareholder-payments.index', compact('payments', 'totalPaid', 'shareholders', 'selected'));
    }

    /** What a percentage of a period is worth, shown before the payout is created. */
    public function quote(Request $request, ShareholderPayoutCalculator $calculator)
    {
        $data = $this->validateTerms($request);
        $shareholder = Shareholder::findOrFail($data['shareholder_id']);
        $quote = $calculator->quote($shareholder, ...$this->terms($data));

        return response()->json(Arr::except($quote, 'incomes'));
    }

    /** Creates a payout and shows its QR. One pending payout per shareholder. */
    public function store(Request $request, ShareholderPayoutCalculator $calculator)
    {
        $data = $this->validateTerms($request);
        [$from, $to, $percentage] = $this->terms($data);

        // One creation at a time, so two requests can't both take the last free percent.
        $payment = Cache::lock('shareholder-payout', 10)->block(5, fn () => DB::transaction(
            function () use ($data, $from, $to, $percentage, $calculator) {
                $shareholder = Shareholder::lockForUpdate()->findOrFail($data['shareholder_id']);
                $pending = $shareholder->payments()->where('status', ShareholderPayment::PENDING)->first();
                if ($pending) {
                    return $pending;
                }

                $quote = $calculator->quote($shareholder, $from, $to, $percentage);
                if ($quote['error']) {
                    throw ValidationException::withMessages(['percentage' => $quote['error']]);
                }

                $payment = $shareholder->payments()->create([
                    'amount' => $quote['amount'],
                    'percentage' => $percentage,
                    'period_from' => $from->toDateString(),
                    'period_to' => $to->toDateString(),
                    'revenue_base' => $quote['revenue'],
                    'bank_name' => $shareholder->bank_name,
                    'bank_bin' => $shareholder->bank_bin,
                    'bank_account' => $shareholder->bank_account,
                    'status' => ShareholderPayment::PENDING,
                ]);

                // Cancelling the payout deletes these links, which frees the orders again.
                foreach (array_chunk($quote['incomes'], 500) as $chunk) {
                    ShareholderPaymentIncome::insert(array_map(
                        fn (array $income) => $income + ['shareholder_payment_id' => $payment->id],
                        $chunk
                    ));
                }

                return $payment;
            }
        ));

        $redirect = redirect()->route('admin.shareholder-payments.show', $payment);

        // Never swap the amount of a QR that may already have been scanned.
        $sameTerms = $payment->percentage === $percentage
            && $payment->period_from?->toDateString() === $from->toDateString()
            && $payment->period_to?->toDateString() === $to->toDateString();
        if (! $payment->wasRecentlyCreated && ! $sameTerms) {
            $redirect->with('error', 'Cổ đông này đang có khoản chờ thanh toán. Hãy xác nhận hoặc hủy khoản đó trước.');
        }

        return $redirect;
    }

    public function show(ShareholderPayment $payment, VietQrService $vietQr)
    {
        $qr = $payment->isPaid() ? null : QrCode::format('svg')->size(320)->margin(2)->errorCorrection('M')
            ->generate($vietQr->payload(
                $payment->bank_bin, $payment->bank_account, $payment->amount, $payment->transferNote()
            ));

        $incomes = $payment->incomes()->orderBy('paid_at')->orderBy('id')->paginate(50);

        return view('admin.shareholder-payments.show', compact('payment', 'qr', 'incomes'));
    }

    /**
     * The admin confirms after transferring: a bank app scan sends no callback to this site.
     */
    public function confirm(Request $request, ShareholderPayment $payment, ShareholderPaymentNotifier $notifier)
    {
        $data = $request->validate([
            'transferred' => ['accepted'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
        ]);

        $confirmed = DB::transaction(function () use ($request, $payment, $data) {
            $now = now();
            // Conditional update: a double click can't confirm (and email) twice.
            $updated = ShareholderPayment::whereKey($payment->id)
                ->where('status', ShareholderPayment::PENDING)
                ->update([
                    'status' => ShareholderPayment::PAID,
                    'transaction_ref' => $data['transaction_ref'] ?? null,
                    'confirmed_by' => $request->user()->id,
                    'paid_at' => $now,
                ]);

            return (bool) $updated;
        });

        if (! $confirmed) {
            return back()->with('error', 'Khoản này đã được xác nhận trước đó.');
        }

        return $this->notify($request, $payment->refresh(), $notifier, 'Đã ghi nhận thanh toán');
    }

    public function resend(Request $request, ShareholderPayment $payment, ShareholderPaymentNotifier $notifier)
    {
        abort_unless($payment->isPaid(), 422);

        return $this->notify($request, $payment, $notifier, 'Đã kiểm tra email');
    }

    public function destroy(ShareholderPayment $payment)
    {
        $deleted = ShareholderPayment::whereKey($payment->id)
            ->where('status', ShareholderPayment::PENDING)->delete();

        return redirect()->route('admin.shareholder-payments.index')->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'Đã hủy khoản chờ thanh toán.' : 'Không thể hủy khoản đã thanh toán.'
        );
    }

    private function validateTerms(Request $request): array
    {
        return $request->validate([
            'shareholder_id' => ['required', Rule::exists('shareholders', 'id')->withoutTrashed()],
            'period_from' => ['required', 'date_format:Y-m-d'],
            // Only finished days: today's revenue can still grow.
            'period_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_from', 'before:today'],
            'percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
        ], [
            'period_to.before' => 'Kỳ doanh thu phải kết thúc trước hôm nay.',
        ], [
            'shareholder_id' => 'cổ đông', 'period_from' => 'ngày bắt đầu',
            'period_to' => 'ngày kết thúc', 'percentage' => 'tỷ lệ',
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon, 2: float} */
    private function terms(array $data): array
    {
        return [
            Carbon::parse($data['period_from'])->startOfDay(),
            Carbon::parse($data['period_to'])->endOfDay(),
            (float) $data['percentage'],
        ];
    }

    private function notify(Request $request, ShareholderPayment $payment, ShareholderPaymentNotifier $notifier, string $message)
    {
        $sent = $notifier->send($payment, $request->user()->email);

        return redirect()->route('admin.shareholder-payments.show', $payment)->with(
            $sent ? 'success' : 'error',
            $sent ? "{$message}. Email đã gửi cho cổ đông và admin."
                  : "{$message}, nhưng có email gửi lỗi. Bấm \"Gửi lại email\"."
        );
    }
}
