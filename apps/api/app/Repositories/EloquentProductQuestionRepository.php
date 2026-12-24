<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\StorePermission;
use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\ProductQuestion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final readonly class EloquentProductQuestionRepository implements ProductQuestionRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function listQuestions(string $productId, int $perPage): LengthAwarePaginator
    {
        PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();

        return ProductQuestion::query()->where('product_id', $productId)->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function ask(User $user, string $productId, string $question): ProductQuestion
    {
        return DB::transaction(function () use ($user, $productId, $question): ProductQuestion {
            $product = PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();

            return ProductQuestion::query()->create(['store_id' => $product->store_id, 'product_id' => $productId,
                'user_id' => $user->id, 'question' => $question]);
        });
    }

    public function answer(User $user, string $storeId, string $productId, string $questionId, string $answer): ProductQuestion
    {
        return DB::transaction(function () use ($user, $storeId, $productId, $questionId, $answer): ProductQuestion {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::ProductsManage, true);
            $question = ProductQuestion::query()->where('store_id', $storeId)->where('product_id', $productId)
                ->whereKey($questionId)->lockForUpdate()->firstOrFail();
            $question->fill(['answer' => $answer, 'answered_by' => $user->id, 'answered_at' => now()])->save();

            return $question;
        });
    }
}
