<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Services\Reviews\Commands\CreateProductReviewCommand;
use App\Services\Reviews\Queries\GetProductReviewsQuery;
use App\Validators\ProductReviewRequest;
use Illuminate\Http\JsonResponse;

final class ProductReviewController extends Controller
{
    public function index(string $product, GetProductReviewsQuery $query): JsonResponse
    {
        return response()->json($query->getProductReviews($product));
    }

    public function store(ProductReviewRequest $request, string $product, CreateProductReviewCommand $command): JsonResponse
    {
        $data = $request->validated();

        return response()->json(['data' => $command->createProductReview(
            $request->authenticatedUser()->id, $product, (int) $data['rating'], $data['body'],
        )], 201);
    }
}
