<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\CatalogueSearchRepositoryInterface;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ComparePublicProductsQuery
{
    public function __construct(private CatalogueSearchRepositoryInterface $repository) {}

    public function comparePublicProducts(array $productIds): Collection
    {
        $products = $this->repository->findComparableProducts($productIds);
        if ($products->count() !== count($productIds)) {
            throw (new ModelNotFoundException())->setModel(Product::class);
        }

        return $products->sortBy(fn ($product) => array_search($product->id, $productIds, true))->values();
    }
}
