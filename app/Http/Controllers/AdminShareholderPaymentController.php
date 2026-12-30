<?php

namespace App\Http\Controllers;

use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Services\ShareholderPaymentNotifier;
use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AdminShareholderPaymentController extends Controller
{
    public function index()
    {
        $payments = ShareholderPayment::with('shareholder')->latest('id')->paginate(20);
        $totalPaid = ShareholderPayment::where('status', ShareholderPayment::PAID)->sum('amount');

        return view('admin.shareholder-payments.index', compact('payments', 'totalPaid'));
    }

    /** Opens a payment (or reuses the pending one) and shows its QR. */
    public function store(Shareholder $shareholder)
    {
        $payment = DB::transaction(function () use ($shareholder) {
            $locked = Shareholder::lockForUpdate()->findOrFail($shareholder->id);

            return $locked->payments()->where('status', ShareholderPayment::PENDING)->first()
                ?? $locked->payments()->create([
                    'amount' => $locked->amount,
                    'bank_name' => $locked->bank_name,
                    'bank_bin' => $locked->bank_bin,
                    'bank_account' => $locked->bank_account,
                    'status' => ShareholderPayment::PENDING,
                ]);
        });

        return redirect()->route('admin.shareholder-payments.show', $payment);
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

            if ($updated) {
                $payment->shareholder->update(['paid_at' => $now]);
            }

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
