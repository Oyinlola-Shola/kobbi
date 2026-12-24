<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

final class ListProductComparisonsQuery
{
    public function listComparisons(string $productIds, $user): array
    {
        return ['comparisons' => []];
    }
}
