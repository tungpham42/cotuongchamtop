<?php

namespace App\Services;

use App\Mail\ShareholderPaymentMail;
use App\Models\ShareholderPayment;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ShareholderPaymentNotifier
{
    /**
     * Sends whichever of the two emails has not gone out yet.
     * Returns false if any of them failed, so the admin can resend.
     */
    public function send(ShareholderPayment $payment, ?string $fallbackAdminEmail): bool
    {
        $shareholderSent = $this->deliver(
            $payment, 'shareholder_notified_at', $payment->shareholder->email, false
        );
        $adminSent = $this->deliver(
            $payment, 'admin_notified_at', config('shareholders.admin_email') ?: $fallbackAdminEmail, true
        );

        return $shareholderSent && $adminSent;
    }

    private function deliver(ShareholderPayment $payment, string $column, ?string $to, bool $forAdmin): bool
    {
        if ($payment->{$column}) {
            return true;
        }
        if (! $to) {
            return false;
        }

        try {
            Mail::to($to)->send(new ShareholderPaymentMail($payment, $forAdmin));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        $payment->update([$column => now()]);

        return true;
    }
}
