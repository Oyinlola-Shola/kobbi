<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\ProductReviewRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentProductReviewRepository implements ProductReviewRepositoryInterface
{
    public function listPublished(string $productId, int $perPage): array
    {
        PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();
        $reviews = ProductReview::query()->where('product_id', $productId)->with('author');
        $summary = (clone $reviews)->toBase()->selectRaw('count(*) as count, avg(rating) as average')->first();
        $page = $reviews->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));

        return ['reviews' => $page, 'summary' => ['count' => (int) $summary->count,
            'average' => $summary->average === null ? null : round((float) $summary->average, 2)]];
    }

    public function save(User $buyer, string $productId, ?string $reviewId, int $rating, string $body): ProductReview
    {
        return DB::transaction(function () use ($buyer, $productId, $reviewId, $rating, $body): ProductReview {
            User::query()->whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            if ($reviewId !== null) {
                $review = ProductReview::query()->where('product_id', $productId)->where('user_id', $buyer->id)
                    ->whereKey($reviewId)->lockForUpdate()->firstOrFail();
                $review->fill(['rating' => $rating, 'body' => $body])->save();

                return $review->load('author');
            }
            PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();
            if (ProductReview::query()->where('product_id', $productId)->where('user_id', $buyer->id)->exists()) {
                throw new RequestConflictException();
            }
            $orders = MarketplaceOrder::query()->where('buyer_user_id', $buyer->id)
                ->where('status', OrderStatus::ReceiptConfirmed)->select('id');
            $item = OrderItem::query()->whereIn('order_id', $orders)->where('product_id', $productId)->firstOrFail();

            return ProductReview::query()->create(['product_id' => $productId, 'user_id' => $buyer->id,
                'order_item_id' => $item->id, 'rating' => $rating, 'body' => $body])->load('author');
        });
    }
}
