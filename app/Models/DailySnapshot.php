<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailySnapshot extends Model
{
    use \App\Traits\HasTenantScope;

    /** @use HasFactory<\Database\Factories\DailySnapshotFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'snapshot_date' => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class, 'account_id');
    }
}

