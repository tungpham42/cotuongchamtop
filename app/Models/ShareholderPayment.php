<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareholderPayment extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';

    protected $fillable = [
        'shareholder_id', 'amount', 'bank_name', 'bank_bin', 'bank_account', 'status',
        'transaction_ref', 'confirmed_by', 'paid_at', 'shareholder_notified_at', 'admin_notified_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'shareholder_notified_at' => 'datetime',
        'admin_notified_at' => 'datetime',
    ];

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(Shareholder::class)->withTrashed();
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /** Transfer description shown in the bank statement. */
    public function transferNote(): string
    {
        return 'SHP' . $this->id;
    }
}
