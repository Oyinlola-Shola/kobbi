<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class PublicStoreVisibility
{
    public static function apply(Builder $stores): Builder
    {
        return $stores->whereNotIn('stores.id', DB::table('platform_restrictions')
            ->select('store_id')->whereNotNull('store_id')->whereNull('lifted_at'));
    }
}
