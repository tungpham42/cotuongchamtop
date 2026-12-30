<?php

namespace App\Mail;

use App\Models\ShareholderPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ShareholderPaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ShareholderPayment $payment, public bool $forAdmin = false)
    {
    }

    public function build()
    {
        $subject = $this->forAdmin
            ? "[Admin] Đã chi trả {$this->payment->transferNote()} cho {$this->payment->shareholder->name}"
            : "Cờ Tướng: xác nhận thanh toán {$this->payment->transferNote()}";

        return $this->subject($subject)->view('emails.shareholderPayment');
    }
}
