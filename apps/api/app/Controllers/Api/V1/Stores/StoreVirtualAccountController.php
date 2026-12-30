<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\VirtualAccounts\Commands\ProvisionStoreVirtualAccountCommand;
use App\Services\VirtualAccounts\Queries\GetStoreVirtualAccountQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreVirtualAccountRequest;
use Illuminate\Http\JsonResponse;

final class StoreVirtualAccountController extends Controller
{
    public function show(StoreVirtualAccountRequest $request, string $storeId, GetStoreVirtualAccountQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getStoreVirtualAccount($request->authenticatedUser(), $storeId,
            (bool) $request->validated('details', false))]);
    }

    public function store(OwnAccountRequest $request, string $storeId, ProvisionStoreVirtualAccountCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->provisionStoreVirtualAccount($request->authenticatedUser(), $storeId)]);
    }
}
