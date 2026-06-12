<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetTransaction extends Model
{
    use \App\Traits\HasTenantScope;

    protected $guarded = [];

    protected $casts = [
        'transaction_time' => 'datetime',
        'info' => 'array',
        'amount' => 'decimal:8',
        'usdt_value' => 'decimal:8',
    ];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class, 'account_id');
    }
}
