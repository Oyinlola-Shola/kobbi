<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Models\User;
use App\Models\ProductQuestion;

final readonly class AskProductQuestionCommand
{
    public function __construct(private ProductQuestionRepositoryInterface $repository) {}

    public function askProductQuestion(User $user, string $productId, string $question): ProductQuestion
    {
        return $this->repository->ask($user, $productId, $question);
    }
}
