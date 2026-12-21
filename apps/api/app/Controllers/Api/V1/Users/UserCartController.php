<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Carts\Commands\RemoveUserCartItemCommand;
use App\Services\Carts\Commands\SetUserCartItemCommand;
use App\Services\Carts\Queries\GetUserCartsQuery;
use App\Validators\AddCartItemRequest;
use App\Validators\OwnAccountRequest;
use App\Validators\SetCartItemRequest;
use Illuminate\Http\JsonResponse;

final class UserCartController extends Controller
{
    public function store(AddCartItemRequest $request, string $store, SetUserCartItemCommand $command): JsonResponse
    {
        $data = $request->validated();
        $command->setUserCartItem($request->authenticatedUser()->id, $store, $data['variantId'], $data['quantity']);

        return response()->json(null, 204);
    }

    public function index(OwnAccountRequest $request, GetUserCartsQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getUserCarts($request->authenticatedUser()->id)])
            ->header('Cache-Control', 'no-store');
    }

    public function set(SetCartItemRequest $request, string $store, string $variant, SetUserCartItemCommand $command): JsonResponse
    {
        $command->setUserCartItem($request->authenticatedUser()->id, $store, $variant, $request->validated('quantity'));

        return response()->json(null, 204);
    }

    public function destroy(OwnAccountRequest $request, string $store, string $variant, RemoveUserCartItemCommand $command): JsonResponse
    {
        $command->removeUserCartItem($request->authenticatedUser()->id, $store, $variant);

        return response()->json(null, 204);
    }
}
