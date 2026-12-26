<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\StorePermission;
use App\Enums\ProductQuestionStatus;
use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Errors\RequestConflictException;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\PlatformAdminAuditLog;
use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\ProductQuestion;
use App\Models\User;
use App\Interfaces\UserActivityRepositoryInterface;
use App\Enums\UserActivityType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final readonly class EloquentProductQuestionRepository implements ProductQuestionRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access, private PlatformAccessRepositoryInterface $platform, private UserActivityRepositoryInterface $activity) {}

    public function listQuestions(string $productId, int $perPage): LengthAwarePaginator
    {
        PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();

        return ProductQuestion::query()->where('product_id', $productId)->where('status', ProductQuestionStatus::Approved)->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function ask(User $user, string $productId, string $question): ProductQuestion
    {
        return DB::transaction(function () use ($user, $productId, $question): ProductQuestion {
            $product = PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();

            $record = ProductQuestion::query()->create(['store_id' => $product->store_id, 'product_id' => $productId,
                'user_id' => $user->id, 'question' => $question, 'status' => ProductQuestionStatus::Pending]);
            $this->activity->record($user, UserActivityType::QuestionSubmitted, $record->id);

            return $record;
        });
    }

    public function answerForProduct(User $user, string $productId, string $questionId, string $answer): ProductQuestion
    {
        $product = PublicCatalogueProducts::eligible()->whereKey($productId)->firstOrFail();

        return $this->answer($user, $product->store_id, $productId, $questionId, $answer);
    }

    public function moderationQueue(User $user, int $perPage): LengthAwarePaginator
    {
        $this->authorizeModerator($user);

        return ProductQuestion::query()->where('status', ProductQuestionStatus::Pending)
            ->orderBy('created_at')->orderBy('id')
            ->paginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function moderate(User $user, string $questionId, ProductQuestionStatus $status, string $reason): ProductQuestion
    {
        $this->authorizeModerator($user);

        return DB::transaction(function () use ($user, $questionId, $status, $reason): ProductQuestion {
            $question = ProductQuestion::query()->whereKey($questionId)->lockForUpdate()->firstOrFail();
            if ($question->status !== ProductQuestionStatus::Pending || $status === ProductQuestionStatus::Pending) {
                throw new RequestConflictException();
            }
            $question->fill(['status' => $status])->save();
            PlatformAdminAuditLog::query()->create(['actor_user_id' => $user->id, 'subject_user_id' => $question->user_id,
                'action' => 'product.question.'.$status->value.':'.$question->id, 'reason' => $reason, 'created_at' => now()]);

            return $question;
        });
    }

    private function authorizeModerator(User $user): void
    {
        if (! $this->platform->hasPermission($user, PlatformPermission::ModerationManage)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::ModerationManage->value);
        }
    }

    public function answer(User $user, string $storeId, string $productId, string $questionId, string $answer): ProductQuestion
    {
        return DB::transaction(function () use ($user, $storeId, $productId, $questionId, $answer): ProductQuestion {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::ProductsManage, true);
            $question = ProductQuestion::query()->where('store_id', $storeId)->where('product_id', $productId)
                ->where('status', ProductQuestionStatus::Approved)->whereKey($questionId)->lockForUpdate()->firstOrFail();
            $question->fill(['answer' => $answer, 'answered_by' => $user->id, 'answered_at' => now()])->save();

            return $question;
        });
    }
}
