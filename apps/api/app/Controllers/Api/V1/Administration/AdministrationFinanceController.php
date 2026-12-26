<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Services\Administration\Queries\ListAdministrationLedgerTransactionsQuery;
use App\Services\Administration\Queries\ListAdministrationReconciliationQuery;
use App\Validators\AdministrationPageRequest;
use Illuminate\Http\JsonResponse;

final class AdministrationFinanceController extends Controller
{
    public function ledger(AdministrationPageRequest $request, ListAdministrationLedgerTransactionsQuery $query): JsonResponse
    {
        $page = $query->listAdministrationLedgerTransactions($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => array_map(fn ($transaction) => ['id' => $transaction->id,
            'reference' => $transaction->reference, 'currency' => $transaction->currency, 'postedAt' => $transaction->posted_at,
            'reversesTransactionId' => $transaction->reverses_transaction_id], $page->items()),
            'nextCursor' => $page->nextCursor()?->encode()]);
    }

    public function reconciliation(AdministrationPageRequest $request, ListAdministrationReconciliationQuery $query): JsonResponse
    {
        $page = $query->listAdministrationReconciliation($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => array_map(fn ($event) => ['id' => $event->id, 'type' => $event->type,
            'status' => $event->status, 'attempts' => $event->attempts, 'createdAt' => $event->created_at], $page->items()),
            'nextCursor' => $page->nextCursor()?->encode()]);
    }
}
