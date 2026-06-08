<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trade extends Model
{
    use \App\Traits\HasTenantScope;

    /** @use HasFactory<\Database\Factories\TradeFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'trade_time' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class, 'account_id');
    }
}

