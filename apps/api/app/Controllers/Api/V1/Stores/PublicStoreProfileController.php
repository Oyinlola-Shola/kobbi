<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\PublicProductDetailResource;
use App\Resources\PublicStoreProfileResource;
use App\Services\Products\Queries\GetPublicProductQuery;
use App\Services\Stores\Queries\GetPublicStoreQuery;

final class PublicStoreProfileController extends Controller
{
    public function show(string $storeSlug, GetPublicStoreQuery $query): PublicStoreProfileResource
    {
        return new PublicStoreProfileResource($query->getPublicStore($storeSlug));
    }

    public function product(string $storeSlug, string $productSlug, GetPublicProductQuery $query): PublicProductDetailResource
    {
        return new PublicProductDetailResource($query->getPublicProduct($storeSlug, $productSlug));
    }
}
