<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncLog extends Model
{
    use \App\Traits\HasTenantScope;

    protected $guarded = [];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class);
    }
}

