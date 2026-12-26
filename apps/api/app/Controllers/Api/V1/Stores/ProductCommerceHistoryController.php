<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\MarketplaceOrderResource;
use App\Services\Orders\Queries\ListProductCommerceHistoryQuery;
use App\Validators\AdministrationPageRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductCommerceHistoryController extends Controller
{
    public function index(AdministrationPageRequest $request, string $storeId, string $productId,
        ListProductCommerceHistoryQuery $query): AnonymousResourceCollection
    {
        return MarketplaceOrderResource::collection($query->listProductCommerceHistory($request->authenticatedUser(), $storeId,
            $productId, (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }
}
