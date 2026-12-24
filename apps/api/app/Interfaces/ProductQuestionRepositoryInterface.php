<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\ProductQuestion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductQuestionRepositoryInterface
{
    public function listQuestions(string $productId, int $perPage): LengthAwarePaginator;

    public function ask(User $user, string $productId, string $question): ProductQuestion;

    public function answer(User $user, string $storeId, string $productId, string $questionId, string $answer): ProductQuestion;
}
