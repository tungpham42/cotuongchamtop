<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shareholder extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'bank_name', 'bank_bin', 'bank_account', 'email', 'amount', 'paid_at'];

    protected $casts = ['amount' => 'integer', 'paid_at' => 'datetime'];

    public function payments(): HasMany
    {
        return $this->hasMany(ShareholderPayment::class);
    }
}
