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
                
                if ($table === 'binance_accounts') {
                    // For the accounts table itself, filter by the user_id column.
                    $builder->where($table . '.user_id', auth()->id());
                } else {
                    // For other tables, filter by account_id that belong to the current user.
                    // We must use withoutGlobalScopes to avoid infinite loops or recursion if BinanceAccount 
                    // also uses this trait, although just querying it is fine since the scope applies cleanly.
                    $accountIds = BinanceAccount::withoutGlobalScopes()
                                    ->where('user_id', auth()->id())
                                    ->pluck('id');
                    
                    $builder->whereIn($table . '.account_id', $accountIds);
                }
            }
        });
    }
}
