<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holding extends Model
{
    use \App\Traits\HasTenantScope;

    /** @use HasFactory<\Database\Factories\HoldingFactory> */
    use HasFactory;

    protected $guarded = [];

    public function account()
    {
        return $this->belongsTo(BinanceAccount::class, 'account_id');
    }
}

