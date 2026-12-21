<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Product;
use App\Models\User;
use App\Enums\ProductStatus;

interface ProductPublicationRepositoryInterface
{
    public function changeProductStatus(User $user, string $storeId, string $productId, ProductStatus $status): Product;
}
