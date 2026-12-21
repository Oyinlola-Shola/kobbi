<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\ProductReviewLimits;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductReviewStatus;
use App\Enums\StorePublicationStatus;
use App\Errors\ProductReviewUnavailableException;
use App\Interfaces\ProductReviewRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseProductReviewRepository implements ProductReviewRepositoryInterface
{
    public function getProductReviews(string $productId): array
    {
        $this->requirePublicProduct($productId);
        $page = DB::table('product_reviews')->where('product_id', $productId)->where('status', ProductReviewStatus::Published->value)->orderByDesc('created_at')
            ->orderByDesc('id')->paginate(ProductReviewLimits::PAGE_SIZE);

        return ['data' => $page->getCollection()->map(fn (object $review): array => $this->reviewResponse($review))->all(),
            'meta' => ['currentPage' => $page->currentPage(), 'lastPage' => $page->lastPage(), 'total' => $page->total()]];
    }

    public function moderateProductReview(string $reviewId, string $actorId, ProductReviewStatus $status, string $reason): array
    {
        return DB::transaction(function () use ($reviewId, $actorId, $status, $reason): array {
            $review = DB::table('product_reviews')->where('id', $reviewId)->lockForUpdate()->firstOrFail();
            if ($review->status !== $status->value) {
                DB::table('product_reviews')->where('id', $reviewId)->update(['status' => $status->value, 'updated_at' => now()]);
                DB::table('product_review_moderations')->insert(['id' => (string) Str::uuid(), 'review_id' => $reviewId,
                    'actor_id' => $actorId, 'status' => $status->value, 'reason' => $reason, 'created_at' => now()]);
            }

            return ['id' => $reviewId, 'status' => $status->value];
        });
    }

    public function createProductReview(string $userId, string $productId, int $rating, string $body): array
    {
        return DB::transaction(function () use ($userId, $productId, $rating, $body): array {
            DB::table('users')->where('id', $userId)->lockForUpdate()->firstOrFail();
            $this->requirePublicProduct($productId);
            $purchase = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
                ->whereColumn('orders.store_id', 'order_items.store_id')
                ->whereColumn('product_variants.store_id', 'order_items.store_id')
                ->where('orders.buyer_user_id', $userId)->where('orders.status', OrderStatus::Paid->value)
                ->where('product_variants.product_id', $productId)->first(['orders.id']);
            if ($purchase === null || DB::table('product_reviews')->where('product_id', $productId)->where('user_id', $userId)->exists()) {
                throw new ProductReviewUnavailableException;
            }
            $review = (object) ['id' => (string) Str::uuid(), 'product_id' => $productId, 'user_id' => $userId,
                'order_id' => $purchase->id, 'rating' => $rating, 'body' => $body, 'created_at' => now(), 'updated_at' => now()];
            DB::table('product_reviews')->insert((array) $review);

            return $this->reviewResponse($review);
        });
    }

    private function requirePublicProduct(string $productId): void
    {
        DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')->where('products.id', $productId)
            ->where('products.status', ProductStatus::Published->value)
            ->where('stores.publication_status', StorePublicationStatus::Published->value)->firstOrFail(['products.id']);
    }

    private function reviewResponse(object $review): array
    {
        return ['id' => $review->id, 'productId' => $review->product_id, 'rating' => (int) $review->rating,
            'body' => $review->body, 'createdAt' => (string) $review->created_at, 'verifiedPurchase' => true];
    }
}
