<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Withdrawals\Commands\RequestWithdrawalCommand;
use App\Services\Withdrawals\Queries\GetStoreWithdrawalsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\RequestWithdrawalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreWithdrawalController extends Controller
{
    public function index(OwnAccountRequest $request, Store $store, GetStoreWithdrawalsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceWithdraw]);

        return response()->json(['data' => $query->getStoreWithdrawals($store->id)])->header('Cache-Control', 'no-store');
    }

    public function store(RequestWithdrawalRequest $request, Store $store, RequestWithdrawalCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceWithdraw]);
        $data = $request->validated();

        return response()->json(['data' => $command->requestWithdrawal($store->id, $request->authenticatedUser()->id,
            $data['destination'], (int) $data['amountMinor'], $data['idempotencyKey'])], 201)->header('Cache-Control', 'no-store');
    }
}
