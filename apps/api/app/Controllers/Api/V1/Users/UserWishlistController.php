<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Wishlists\Commands\AddUserWishlistProductCommand;
use App\Services\Wishlists\Commands\RemoveUserWishlistProductCommand;
use App\Services\Wishlists\Queries\GetUserWishlistQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class UserWishlistController extends Controller
{
    public function index(OwnAccountRequest $request, GetUserWishlistQuery $query): JsonResponse
    {
        return response()->json($query->getUserWishlist($request->authenticatedUser()->id))
            ->header('Cache-Control', 'no-store');
    }

    public function store(OwnAccountRequest $request, string $product, AddUserWishlistProductCommand $command): JsonResponse
    {
        $command->addUserWishlistProduct($request->authenticatedUser()->id, $product);

        return response()->json(null, 204);
    }

    public function destroy(OwnAccountRequest $request, string $product, RemoveUserWishlistProductCommand $command): JsonResponse
    {
        $command->removeUserWishlistProduct($request->authenticatedUser()->id, $product);

        return response()->json(null, 204);
    }
}
