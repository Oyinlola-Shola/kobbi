<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Reviews\Commands\CreateReviewCommand;
use App\Validators\CreateReviewRequest;

final class ReviewController
{
    public function store(CreateReviewRequest $request, CreateReviewCommand $command): JsonResponse
    {
        $review = $command->createReview(
            $request->user(),
            $request->validated()
        );
        return response()->json(['data' => $review], 201);
    }
}
