<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Services\Discovery\Queries\GetCatalogIndexQuery;
use Illuminate\Http\JsonResponse;

final class DiscoveryController extends Controller
{
    public function index(GetCatalogIndexQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getCatalogIndex()]);
    }
}
