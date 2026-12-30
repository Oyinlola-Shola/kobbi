<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Models\User;
use App\Models\ProductQuestion;
use App\Enums\ProductQuestionStatus;

final readonly class ModerateProductQuestionCommand
{
    public function __construct(private ProductQuestionRepositoryInterface $repository) {}

    public function moderateProductQuestion(User $user, string $questionId, ProductQuestionStatus $status, string $reason): ProductQuestion
    {
        return $this->repository->moderate($user, $questionId, $status, $reason);
    }
}
