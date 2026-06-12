<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use App\Models\BinanceAccount;

trait HasTenantScope
{
    /**
     * Boot the trait and apply the global scope.
     */
    protected static function bootHasTenantScope()
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            // Only apply the scope if a user is currently authenticated via the web guard.
            // This allows console commands (like cron jobs) to query all data without restrictions.
            if (auth()->check()) {
                $table = (new static)->getTable();
                $userId = auth()->id();
                
                if ($table === 'binance_accounts') {
                    // For the accounts table itself, filter by the user_id column.
                    $builder->where($table . '.user_id', $userId);
                } else {
                    // Cache the account IDs statically to prevent redundant DB queries on every single Eloquent call.
                    static $cachedAccountIds = [];
                    
                    if (!isset($cachedAccountIds[$userId])) {
                        $cachedAccountIds[$userId] = BinanceAccount::withoutGlobalScopes()
                                        ->where('user_id', $userId)
                                        ->pluck('id');
                    }
                    
                    $builder->whereIn($table . '.account_id', $cachedAccountIds[$userId]);
                }
            }
        });
    }
}
