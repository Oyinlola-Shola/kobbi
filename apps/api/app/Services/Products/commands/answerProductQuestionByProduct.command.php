<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Models\User;
use App\Models\ProductQuestion;

final readonly class AnswerProductQuestionByProductCommand
{
    public function __construct(private ProductQuestionRepositoryInterface $repository) {}

    public function answerProductQuestionByProduct(User $user, string $productId, string $questionId, string $answer): ProductQuestion
    {
        return $this->repository->answerForProduct($user, $productId, $questionId, $answer);
    }
}
