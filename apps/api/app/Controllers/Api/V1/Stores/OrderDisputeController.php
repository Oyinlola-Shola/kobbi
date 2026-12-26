<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Disputes\Commands\AttachOrderDisputeEvidenceCommand;
use App\Services\Disputes\Commands\OpenOrderDisputeCommand;
use App\Services\Disputes\Queries\ListBuyerOrderDisputesQuery;
use App\Validators\DisputeEvidenceRequest;
use App\Validators\OpenOrderDisputeRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class OrderDisputeController extends Controller
{
    public function index(OwnAccountRequest $request, string $orderId, ListBuyerOrderDisputesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listBuyerOrderDisputes($request->authenticatedUser(), $orderId)]);
    }

    public function store(OpenOrderDisputeRequest $request, string $orderId, OpenOrderDisputeCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->openOrderDispute($request->authenticatedUser(), $orderId, $request->validated('reason'))], 201);
    }

    public function evidence(DisputeEvidenceRequest $request, string $orderId, string $disputeId, AttachOrderDisputeEvidenceCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->attachOrderDisputeEvidence($request->authenticatedUser(),
            $orderId, $disputeId, $request->validated('mediaFileId'))], 201);
    }
}
