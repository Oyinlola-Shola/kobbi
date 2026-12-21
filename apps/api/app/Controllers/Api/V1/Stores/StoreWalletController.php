<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Wallets\Queries\GetStoreWalletHistoryQuery;
use App\Services\Wallets\Queries\GetStoreWalletQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreWalletController extends Controller
{
    public function show(OwnAccountRequest $request, Store $store, GetStoreWalletQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceView]);

        return response()->json(['data' => $query->getStoreWallet($store->id)])->header('Cache-Control', 'no-store');
    }

    public function history(OwnAccountRequest $request, Store $store, GetStoreWalletHistoryQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceView]);

        return response()->json($query->getStoreWalletHistory($store->id))->header('Cache-Control', 'no-store');
    }
}
