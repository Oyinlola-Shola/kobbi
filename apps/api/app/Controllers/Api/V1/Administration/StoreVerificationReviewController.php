<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Enums\StoreVerificationSubmissionStatus;
use App\Services\StoreVerification\Commands\DecideStoreVerificationCommand;
use App\Services\StoreVerification\Queries\ListStoreVerificationReviewsQuery;
use App\Validators\DecideStoreVerificationRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class StoreVerificationReviewController extends Controller
{
    public function index(OwnAccountRequest $request, ListStoreVerificationReviewsQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listStoreVerificationReviews(
            $request->authenticatedUser(), (int) $request->query('limit', PaginationLimits::DEFAULT_PER_PAGE),
        )]);
    }

    public function decide(string $submissionId, DecideStoreVerificationRequest $request, DecideStoreVerificationCommand $command): JsonResponse
    {
        $data = $request->validated();
        $submission = $command->decideStoreVerification(
            $request->authenticatedUser(), $submissionId, StoreVerificationSubmissionStatus::from($data['decision']), $data['reason'],
        );
        return response()->json(['data' => ['id' => $submission->id, 'status' => $submission->status->value]]);
    }
}
