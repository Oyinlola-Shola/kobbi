<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductQuestionRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListPendingProductQuestionsQuery
{
    public function __construct(private ProductQuestionRepositoryInterface $repository) {}

    public function listPendingProductQuestions(User $user, int $perPage): LengthAwarePaginator
    {
        return $this->repository->moderationQueue($user, $perPage);
    }
}
