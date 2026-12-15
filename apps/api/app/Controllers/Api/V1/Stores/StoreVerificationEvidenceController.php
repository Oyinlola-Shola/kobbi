<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\StoreVerification\Commands\SubmitStoreVerificationEvidenceCommand;
use App\Services\StoreVerification\Commands\RemoveStoreVerificationEvidenceCommand;
use App\Services\StoreVerification\Queries\GetStoreVerificationEvidenceQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\SubmitStoreVerificationEvidenceRequest;
use Illuminate\Http\JsonResponse;

final class StoreVerificationEvidenceController extends Controller
{
    public function show(string $storeId, OwnAccountRequest $request, GetStoreVerificationEvidenceQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getStoreVerificationEvidence($request->authenticatedUser(), $storeId)]);
    }

    public function store(string $storeId, SubmitStoreVerificationEvidenceRequest $request, SubmitStoreVerificationEvidenceCommand $command): JsonResponse
    {
        $submission = $command->submitStoreVerificationEvidence(
            $request->authenticatedUser(), $storeId, $request->validated('mediaFileIds'),
        );
        return response()->json(['data' => ['id' => $submission->id, 'status' => $submission->status->value]], 201);
    }

    public function destroy(string $storeId, string $mediaFileId, OwnAccountRequest $request, RemoveStoreVerificationEvidenceCommand $command): \Illuminate\Http\Response
    {
        $command->removeStoreVerificationEvidence($request->authenticatedUser(), $storeId, $mediaFileId);
        return response()->noContent();
    }
}
