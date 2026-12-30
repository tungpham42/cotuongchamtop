<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The share one shareholder payout takes from one PayOS order. */
class ShareholderPaymentIncome extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'shareholder_payment_id', 'payos_payment_id', 'order_code', 'income_amount', 'share_amount', 'paid_at',
    ];

    protected $casts = [
        'order_code' => 'integer',
        'income_amount' => 'integer',
        'share_amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ShareholderPayment::class, 'shareholder_payment_id');
    }

    public function payosPayment(): BelongsTo
    {
        return $this->belongsTo(PayosPayment::class);
    }
}
