<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\Services\Products\Dtos\UpdateProductDraftData;

final readonly class UpdateProductDraftCommand
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function updateProductDraft(User $user, string $storeId, string $productId, UpdateProductDraftData $data): Product
    {
        return $this->productRepository->updateStoreDraft($user, $storeId, $productId, $data);
    }
}
