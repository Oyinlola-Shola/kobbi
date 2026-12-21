<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Disputes\Commands\AddOrderDisputeEvidenceCommand;
use App\Services\Disputes\Commands\OpenOrderDisputeCommand;
use App\Services\Disputes\Queries\GetOrderDisputesQuery;
use App\Validators\AddOrderDisputeEvidenceRequest;
use App\Validators\OpenOrderDisputeRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class OrderDisputeController extends Controller
{
    public function index(OwnAccountRequest $request, string $order, GetOrderDisputesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getOrderDisputes($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }

    public function store(OpenOrderDisputeRequest $request, string $order, OpenOrderDisputeCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->openOrderDispute(
            $request->authenticatedUser()->id, $order, $request->validated('reason'),
        )], 201)->header('Cache-Control', 'no-store');
    }

    public function evidence(AddOrderDisputeEvidenceRequest $request, string $order, string $dispute, AddOrderDisputeEvidenceCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->addOrderDisputeEvidence(
            $request->authenticatedUser()->id, $order, $dispute, $request->validated('body'),
        )], 201)->header('Cache-Control', 'no-store');
    }
}
