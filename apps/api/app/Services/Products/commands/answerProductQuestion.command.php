<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Models\User;
use App\Models\ProductQuestion;

final readonly class AnswerProductQuestionCommand
{
    public function __construct(private ProductQuestionRepositoryInterface $repository) {}

    public function answerProductQuestion(User $user, string $storeId, string $productId, string $questionId, string $answer): ProductQuestion
    {
        return $this->repository->answer($user, $storeId, $productId, $questionId, $answer);
    }
}
