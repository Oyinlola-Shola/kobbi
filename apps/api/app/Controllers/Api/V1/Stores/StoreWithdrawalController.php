<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\StoreWithdrawalResource;
use App\Services\Withdrawals\Commands\RequestStoreWithdrawalCommand;
use App\Services\Withdrawals\Queries\ListStoreWithdrawalsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreWithdrawalRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreWithdrawalController extends Controller
{
    public function index(OwnAccountRequest $request, string $storeId, ListStoreWithdrawalsQuery $query): AnonymousResourceCollection
    {
        return StoreWithdrawalResource::collection($query->listStoreWithdrawals($request->authenticatedUser(), $storeId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function store(StoreWithdrawalRequest $request, string $storeId, RequestStoreWithdrawalCommand $command): StoreWithdrawalResource
    {
        return new StoreWithdrawalResource($command->requestStoreWithdrawal($request->authenticatedUser(), $storeId,
            $request->validated('amountMinor'), $request->validated('currency'), $request->validated('destinationId'),
            $request->validated('idempotencyKey'), $request->validated('password'), $request->validated('code')));
    }
}
