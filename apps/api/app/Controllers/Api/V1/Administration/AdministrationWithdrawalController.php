<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\StoreWithdrawalResource;
use App\Services\Withdrawals\Queries\ListAdministrationWithdrawalsQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AdministrationWithdrawalController extends Controller
{
    public function index(OwnAccountRequest $request, ListAdministrationWithdrawalsQuery $query): AnonymousResourceCollection
    {
        return StoreWithdrawalResource::collection($query->listAdministrationWithdrawals($request->authenticatedUser(),
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }
}
