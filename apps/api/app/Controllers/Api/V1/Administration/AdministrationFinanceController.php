<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Services\Administration\Queries\ListAdministrationLedgerTransactionsQuery;
use App\Services\Reconciliation\Queries\ListPlatformEscrowBalancesQuery;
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
            'status' => $event->status, 'attempts' => $event->attempts, 'createdAt' => $event->created_at,
            'disputeReference' => $event->dispute_reference, 'chargeReference' => $event->charge_reference,
            'verifiedDisputeStatus' => $event->verified_dispute_status, 'disputeUpdatedAt' => $event->dispute_updated_at], $page->items()),
            'nextCursor' => $page->nextCursor()?->encode()]);
    }
    public function escrowBalances(AdministrationPageRequest $request, ListPlatformEscrowBalancesQuery $query): JsonResponse
    {
        $page = $query->listPlatformEscrowBalances($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => array_map(fn ($snapshot) => [
            'id' => $snapshot->id, 'currency' => $snapshot->currency, 'heldMinor' => (int) $snapshot->held_minor,
            'availableMinor' => $snapshot->available_minor === null ? null : (int) $snapshot->available_minor,
            'pendingMinor' => $snapshot->pending_minor === null ? null : (int) $snapshot->pending_minor,
            'reserveMinor' => $snapshot->reserve_minor === null ? null : (int) $snapshot->reserve_minor,
            'status' => $snapshot->status, 'createdAt' => $snapshot->created_at,
        ], $page->items()), 'nextCursor' => $page->nextCursor()?->encode()]);
    }

}
