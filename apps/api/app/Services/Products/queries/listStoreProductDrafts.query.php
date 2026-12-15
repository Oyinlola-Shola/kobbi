<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListStoreProductDraftsQuery
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function listStoreProductDrafts(User $user, string $storeId): Collection
    {
        return $this->productRepository->listStoreDrafts($user, $storeId);
    }
}
