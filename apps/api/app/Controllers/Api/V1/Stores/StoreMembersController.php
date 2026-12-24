<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Stores\Queries\ListStoreMembersQuery;
use App\Services\Stores\Commands\InviteStoreMemberCommand;

final class StoreMembersController
{
    public function index(Request $request, ListStoreMembersQuery $query): JsonResponse
    {
        $members = $query->listStoreMembers($request->user());
        return response()->json(['data' => $members]);
    }

    public function store(Request $request, InviteStoreMemberCommand $command): JsonResponse
    {
        $command->inviteStoreMember($request->user(), $request->all());
        return response()->json(['message' => 'Member invited']);
    }
}
