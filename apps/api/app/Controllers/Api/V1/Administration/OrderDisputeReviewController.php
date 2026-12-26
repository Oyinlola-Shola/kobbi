<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\AdministrationDisputeResource;
use App\Services\Disputes\Commands\DecideOrderDisputeCommand;
use App\Services\Disputes\Queries\GetAdministrationDisputeQuery;
use App\Services\Disputes\Queries\ListAdministrationDisputesQuery;
use App\Validators\DisputeResolutionRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderDisputeReviewController extends Controller
{
    public function index(OwnAccountRequest $request, ListAdministrationDisputesQuery $query): AnonymousResourceCollection
    {
        return AdministrationDisputeResource::collection($query->listAdministrationDisputes($request->authenticatedUser(),
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function show(OwnAccountRequest $request, string $disputeId, GetAdministrationDisputeQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getAdministrationDispute($request->authenticatedUser(), $disputeId)]);
    }

    public function resolve(DisputeResolutionRequest $request, string $disputeId, DecideOrderDisputeCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->decideOrderDispute($request->authenticatedUser(), $disputeId,
            $request->validated('resolution'), $request->validated('reason'), $request->validated('password'), $request->validated('code'))]);
    }
}
