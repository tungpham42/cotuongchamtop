<?php

namespace App\Http\Controllers;

use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Services\ShareholderPaymentNotifier;
use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AdminShareholderPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = ShareholderPayment::with('shareholder')->latest('id')->paginate(20);
        $totalPaid = ShareholderPayment::where('status', ShareholderPayment::PAID)->sum('amount');
        $shareholders = Shareholder::orderBy('name')->get();
        $selected = (int) old('shareholder_id', $request->query('shareholder'));

        return view('admin.shareholder-payments.index', compact('payments', 'totalPaid', 'shareholders', 'selected'));
    }

    /** Creates a payout and shows its QR. One pending payout per shareholder. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'shareholder_id' => ['required', Rule::exists('shareholders', 'id')->withoutTrashed()],
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999999'],
        ], [], ['shareholder_id' => 'cổ đông', 'amount' => 'số tiền']);

        $payment = DB::transaction(function () use ($data) {
            $shareholder = Shareholder::lockForUpdate()->findOrFail($data['shareholder_id']);

            return $shareholder->payments()->where('status', ShareholderPayment::PENDING)->first()
                ?? $shareholder->payments()->create([
                    'amount' => $data['amount'],
                    'bank_name' => $shareholder->bank_name,
                    'bank_bin' => $shareholder->bank_bin,
                    'bank_account' => $shareholder->bank_account,
                    'status' => ShareholderPayment::PENDING,
                ]);
        });

        $redirect = redirect()->route('admin.shareholder-payments.show', $payment);

        // Never swap the amount of a QR that may already have been scanned.
        if (! $payment->wasRecentlyCreated && $payment->amount !== (int) $data['amount']) {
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

        return view('admin.shareholder-payments.show', compact('payment', 'qr'));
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
