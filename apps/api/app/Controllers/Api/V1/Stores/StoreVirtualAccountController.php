<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\VirtualAccounts\Commands\ProvisionStoreVirtualAccountCommand;
use App\Services\VirtualAccounts\Queries\GetStoreVirtualAccountQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreVirtualAccountController extends Controller
{
    public function show(OwnAccountRequest $request, Store $store, GetStoreVirtualAccountQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceView]);
        $canManage = Gate::allows('hasPermission', [$store, StorePermission::FinanceManage]);

        return response()->json(['data' => $query->getStoreVirtualAccount($store->id, $canManage)])->header('Cache-Control', 'no-store');
    }

    public function store(OwnAccountRequest $request, Store $store, ProvisionStoreVirtualAccountCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceManage]);

        return response()->json(['data' => $command->provisionStoreVirtualAccount($store->id)])->header('Cache-Control', 'no-store');
    }
}
