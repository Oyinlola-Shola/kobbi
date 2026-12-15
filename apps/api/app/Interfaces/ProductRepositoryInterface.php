<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Product;
use App\Models\User;
use App\Services\Products\Dtos\CreateProductDraftData;
use App\Services\Products\Dtos\UpdateProductDraftData;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    public function createStoreDraft(User $user, string $storeId, CreateProductDraftData $data): Product;

    public function listStoreDrafts(User $user, string $storeId): Collection;

    public function updateStoreDraft(User $user, string $storeId, string $productId, UpdateProductDraftData $data): Product;

}
