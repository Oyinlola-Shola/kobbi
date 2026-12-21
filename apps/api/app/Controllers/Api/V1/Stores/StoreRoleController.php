<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\StoreRoles\Commands\CreateStoreRoleCommand;
use App\Services\StoreRoles\Commands\DeleteStoreRoleCommand;
use App\Services\StoreRoles\Commands\UpdateStoreRoleCommand;
use App\Services\StoreRoles\Queries\GetStoreRolesQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreRoleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class StoreRoleController extends Controller
{
    public function index(Store $store, GetStoreRolesQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::MembersManage]);

        return response()->json(['data' => $query->getStoreRoles($store->id)]);
    }

    public function store(StoreRoleRequest $request, Store $store, CreateStoreRoleCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::MembersManage]);
        $data = $request->validated();

        return response()->json(['data' => $command->createStoreRole(
            $store->id, $request->authenticatedUser(), $data['name'], $data['permissions'],
        )], 201);
    }

    public function update(
        StoreRoleRequest $request,
        Store $store,
        string $role,
        UpdateStoreRoleCommand $command,
    ): JsonResponse {
        Gate::authorize('hasPermission', [$store, StorePermission::MembersManage]);
        $data = $request->validated();

        return response()->json(['data' => $command->updateStoreRole(
            $store->id, $role, $request->authenticatedUser(), $data['name'], $data['permissions'],
        )]);
    }

    public function destroy(Store $store, string $role, OwnAccountRequest $request, DeleteStoreRoleCommand $command): Response
    {
        Gate::authorize('hasPermission', [$store, StorePermission::MembersManage]);
        $command->deleteStoreRole($store->id, $role);

        return response()->noContent();
    }
}
