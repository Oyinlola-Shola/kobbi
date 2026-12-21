<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Enums\PlatformPermission;
use App\Enums\ProductReviewStatus;
use App\Services\Reviews\Commands\ModerateProductReviewCommand;
use App\Validators\ProductReviewModerationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class AdminProductReviewController extends Controller
{
    public function update(ProductReviewModerationRequest $request, string $review, ModerateProductReviewCommand $command): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::ReviewsModerate);
        $data = $request->validated();

        return response()->json(['data' => $command->moderateProductReview($review, $request->authenticatedUser()->id,
            ProductReviewStatus::from($data['status']), $data['reason'])])->header('Cache-Control', 'no-store');
    }
}
