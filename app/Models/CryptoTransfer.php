<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CryptoTransfer extends Model
{
    use \App\Traits\HasTenantScope;

    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class, 'account_id');
    }
}

