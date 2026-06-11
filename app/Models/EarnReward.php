<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EarnReward extends Model
{
    protected $fillable = [
        'account_id',
        'asset',
        'amount',
        'usdt_value',
        'type',
        'reward_time',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'usdt_value' => 'decimal:8',
        'reward_time' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class, 'account_id');
    }
}
