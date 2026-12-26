<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\StoreLedgerEntryResource;
use App\Services\Wallets\Queries\GetStoreWalletQuery;
use App\Services\Wallets\Queries\ListStoreLedgerEntriesQuery;
use App\Validators\StoreWalletRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreWalletController extends Controller
{
    public function show(StoreWalletRequest $request, string $storeId, GetStoreWalletQuery $query): JsonResponse
    {
        $balances = $query->getStoreWallet($request->authenticatedUser(), $storeId,
            $request->validated('currency', BachsProtocolConstants::STORE_CURRENCY));

        return response()->json(['data' => $balances]);
    }

    public function transactions(StoreWalletRequest $request, string $storeId, ListStoreLedgerEntriesQuery $query): AnonymousResourceCollection
    {
        $entries = $query->listStoreLedgerEntries($request->authenticatedUser(), $storeId,
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return StoreLedgerEntryResource::collection($entries);
    }
}
