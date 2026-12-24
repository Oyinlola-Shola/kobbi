<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Stores\Queries\ListStoreRolesQuery;
use App\Services\Stores\Commands\GrantStoreRoleCommand;

final class StoreRolesController
{
    public function index(Request $request, ListStoreRolesQuery $query): JsonResponse
    {
        $roles = $query->listStoreRoles($request->user());
        return response()->json(['data' => $roles]);
    }

    public function store(Request $request, GrantStoreRoleCommand $command): JsonResponse
    {
        $command->grantStoreRole($request->user(), $request->all());
        return response()->json(['message' => 'Role granted']);
    }
}
