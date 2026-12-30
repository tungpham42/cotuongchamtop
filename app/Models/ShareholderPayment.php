<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShareholderPayment extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';

    protected $fillable = [
        'shareholder_id', 'amount', 'bank_name', 'bank_bin', 'bank_account', 'status',
        'percentage', 'period_from', 'period_to', 'revenue_base',
        'transaction_ref', 'confirmed_by', 'paid_at', 'shareholder_notified_at', 'admin_notified_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'percentage' => 'float',
        'period_from' => 'date',
        'period_to' => 'date',
        'revenue_base' => 'integer',
        'paid_at' => 'datetime',
        'shareholder_notified_at' => 'datetime',
        'admin_notified_at' => 'datetime',
    ];

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(Shareholder::class)->withTrashed();
    }

    /** The PayOS orders this payout is taken from. */
    public function incomes(): HasMany
    {
        return $this->hasMany(ShareholderPaymentIncome::class);
    }

    /** Confirmed payouts: the only money counted as "Tiền ra" in the Finance panel. */
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::PAID);
    }

    /** "12,5%", or a dash for payouts created before percentages existed. */
    public function percentageLabel(): string
    {
        return $this->percentage === null
            ? '—'
            : rtrim(rtrim(number_format($this->percentage, 2, ',', '.'), '0'), ',') . '%';
    }

    public function periodLabel(): string
    {
        return $this->period_from && $this->period_to
            ? $this->period_from->format('d/m/Y') . ' – ' . $this->period_to->format('d/m/Y')
            : '—';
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
