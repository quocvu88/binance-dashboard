<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BinanceAccount extends Model
{
    use \App\Traits\HasTenantScope;

    /** @use HasFactory<\Database\Factories\BinanceAccountFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'sync_start_date' => 'date',
        'last_sync_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function trades()
    {
        return $this->hasMany(Trade::class, 'account_id');
    }

    public function holdings()
    {
        return $this->hasMany(Holding::class, 'account_id');
    }

    public function dailySnapshots()
    {
        return $this->hasMany(DailySnapshot::class, 'account_id');
    }

    public function syncSymbols()
    {
        return $this->hasMany(AccountSyncSymbol::class, 'account_id');
    }
}

