<?php

namespace App\Http\Controllers;

use App\Models\PayosPayment;
use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Services\ShareholderPaymentNotifier;
use App\Services\ShareholderPayoutCalculator;
use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

class AdminShareholderPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = ShareholderPayment::with('shareholder', 'income')->withCount('incomes')->latest('id')->paginate(20);
        $totalPaid = ShareholderPayment::paid()->sum('amount');
        $shareholders = Shareholder::orderBy('name')->get();
        $selected = (int) old('shareholder_id', $request->query('shareholder'));

        $orderCode = old('order_code', $request->query('order'));
        // Suggestions only: the code of any older paid order can still be typed in.
        $recentOrders = PayosPayment::where('status', PayosPayment::STATUS_PAID)
            ->latest('paid_at')->latest('id')->limit(100)->get();

        return view('admin.shareholder-payments.index', compact(
            'payments', 'totalPaid', 'shareholders', 'selected', 'orderCode', 'recentOrders'
        ));
    }

    /** What a percentage of an order is worth, shown before the payout is created. */
    public function quote(Request $request, ShareholderPayoutCalculator $calculator)
    {
        $data = $this->validateTerms($request);
        $quote = $calculator->quote(
            Shareholder::findOrFail($data['shareholder_id']),
            $this->order($data),
            (float) $data['percentage']
        );

        return response()->json(Arr::except($quote, 'income'));
    }

    /** Creates a payout for one order and shows its QR. One pending payout per shareholder. */
    public function store(Request $request, ShareholderPayoutCalculator $calculator)
    {
        $data = $this->validateTerms($request);
        $percentage = (float) $data['percentage'];

        // One creation at a time, so two requests can't both take the last free percent.
        $payment = Cache::lock('shareholder-payout', 10)->block(5, fn () => DB::transaction(
            function () use ($data, $percentage, $calculator) {
                $shareholder = Shareholder::lockForUpdate()->findOrFail($data['shareholder_id']);
                $pending = $shareholder->payments()->where('status', ShareholderPayment::PENDING)->first();
                if ($pending) {
                    return $pending;
                }

                $quote = $calculator->quote($shareholder, $this->order($data), $percentage);
                if ($quote['error']) {
                    throw ValidationException::withMessages(['percentage' => $quote['error']]);
                }

                $payment = $shareholder->payments()->create([
                    'amount' => $quote['amount'],
                    'percentage' => $percentage,
                    'revenue_base' => $quote['revenue'],
                    'bank_name' => $shareholder->bank_name,
                    'bank_bin' => $shareholder->bank_bin,
                    'bank_account' => $shareholder->bank_account,
                    'status' => ShareholderPayment::PENDING,
                ]);

                // Cancelling the payout deletes this link, which frees the order again.
                $payment->incomes()->create($quote['income']);

                return $payment;
            }
        ));

        $redirect = redirect()->route('admin.shareholder-payments.show', $payment);

        // Never swap the amount of a QR that may already have been scanned.
        $sameTerms = $payment->percentage === $percentage
            && $payment->incomes()->count() === 1
            && $payment->incomes()->where('order_code', $data['order_code'])->exists();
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
            'order_code' => ['required', 'integer', Rule::exists('payos_payments', 'order_code')
                ->where('status', PayosPayment::STATUS_PAID)],
            'percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
        ], [
            'order_code.exists' => 'Không tìm thấy giao dịch PayOS đã thanh toán với mã này.',
        ], [
            'shareholder_id' => 'cổ đông', 'order_code' => 'mã đơn PayOS', 'percentage' => 'tỷ lệ',
        ]);
    }

    private function order(array $data): PayosPayment
    {
        return PayosPayment::where('status', PayosPayment::STATUS_PAID)
            ->where('order_code', $data['order_code'])
            ->firstOrFail();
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
