<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\Services\Products\Dtos\CreateProductDraftData;

final readonly class CreateProductDraftCommand
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function createProductDraft(User $user, string $storeId, CreateProductDraftData $data): Product
    {
        return $this->productRepository->createStoreDraft($user, $storeId, $data);
    }
}
