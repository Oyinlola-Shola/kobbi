<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Services\Settlements\Queries\ListSettlementStatementsQuery;
use App\Validators\AdministrationPageRequest;
use Illuminate\Http\JsonResponse;

final class SettlementStatementController extends Controller
{
    public function index(AdministrationPageRequest $request, ListSettlementStatementsQuery $query, ?string $storeId = null): JsonResponse
    {
        $page = $query->listSettlementStatements($request->authenticatedUser(), $storeId,
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => array_map(fn ($row) => [
            'id' => $row->id, 'orderId' => $row->order_id, 'storeId' => $row->store_id, 'currency' => $row->currency,
            'grossMinor' => (int) $row->total_minor, 'commissionMinor' => (int) $row->commission_minor,
            'processingFeeMinor' => (int) $row->total_minor - (int) $row->commission_minor - (int) $row->locked_minor,
            'releasedMinor' => (int) $row->locked_minor, 'ledgerTransactionId' => $row->ledger_transaction_id,
            'releasedAt' => $row->created_at,
        ], $page->items()), 'nextCursor' => $page->nextCursor()?->encode()]);
    }
}
