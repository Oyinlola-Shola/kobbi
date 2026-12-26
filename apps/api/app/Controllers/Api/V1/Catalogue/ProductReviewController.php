<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\ProductReviewResource;
use App\Services\Products\Commands\SaveProductReviewCommand;
use App\Services\Products\Queries\ListProductReviewsQuery;
use App\Validators\ProductReviewRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductReviewController extends Controller
{
    public function index(Request $request, string $productId, ListProductReviewsQuery $query): AnonymousResourceCollection
    {
        $result = $query->listProductReviews($productId, $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return ProductReviewResource::collection($result['reviews'])->additional(['summary' => $result['summary']]);
    }

    public function store(ProductReviewRequest $request, string $productId, SaveProductReviewCommand $command): ProductReviewResource
    {
        return new ProductReviewResource($command->saveProductReview($request->authenticatedUser(), $productId, null,
            $request->validated('rating'), $request->validated('body')));
    }

    public function update(ProductReviewRequest $request, string $productId, string $reviewId, SaveProductReviewCommand $command): ProductReviewResource
    {
        return new ProductReviewResource($command->saveProductReview($request->authenticatedUser(), $productId, $reviewId,
            $request->validated('rating'), $request->validated('body')));
    }
}
