<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductQuestionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListProductQuestionsQuery
{
    public function __construct(private ProductQuestionRepositoryInterface $repository) {}

    public function listProductQuestions(string $productId, int $perPage): LengthAwarePaginator
    {
        return $this->repository->listQuestions($productId, $perPage);
    }
}
