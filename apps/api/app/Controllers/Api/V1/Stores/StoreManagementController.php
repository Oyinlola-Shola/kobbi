<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Stores\Commands\DeleteStoreRoleCommand;
use Illuminate\Http\Response;
use App\Resources\StoreManagementResource;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreSettingsRequest;
use App\Validators\StoreRoleRequest;
use App\Validators\StoreMemberRequest;
use App\Validators\StoreMemberRoleRequest;
use App\Validators\StoreInvitationRequest;
use Illuminate\Http\JsonResponse;
use App\Services\Stores\Queries\GetStoreSettingsQuery;
use App\Services\Stores\Commands\UpdateStoreSettingsCommand;
use App\Services\Stores\Queries\ListStoreRolesQuery;
use App\Services\Stores\Commands\SaveStoreRoleCommand;
use App\Services\Stores\Queries\ListStoreMembersQuery;
use App\Services\Stores\Commands\InviteStoreMemberCommand;
use App\Services\Stores\Commands\AcceptStoreInvitationCommand;
use App\Services\Stores\Commands\ChangeStoreMemberCommand;

final class StoreManagementController extends Controller
{
    public function settings(OwnAccountRequest $request, string $storeId, GetStoreSettingsQuery $query): JsonResponse
    {
        return response()->json(['data' => StoreManagementResource::settings($query->getStoreSettings($request->authenticatedUser(), $storeId))]);
    }

    public function updateSettings(StoreSettingsRequest $request, string $storeId, UpdateStoreSettingsCommand $command): JsonResponse
    {
        $store = $command->updateStoreSettings($request->authenticatedUser(), $storeId, $request->validated());

        return response()->json(['data' => StoreManagementResource::settings($store)]);
    }

    public function roles(OwnAccountRequest $request, string $storeId, ListStoreRolesQuery $query): JsonResponse
    {
        $roles = $query->listStoreRoles($request->authenticatedUser(), $storeId);

        return response()->json(['data' => $roles->map(StoreManagementResource::role)->values()]);
    }

    public function createRole(StoreRoleRequest $request, string $storeId, SaveStoreRoleCommand $command): JsonResponse
    {
        return $this->saveRole($request, $storeId, null, $command);
    }

    public function updateRole(StoreRoleRequest $request, string $storeId, string $roleId, SaveStoreRoleCommand $command): JsonResponse
    {
        return $this->saveRole($request, $storeId, $roleId, $command);
    }

    public function deleteRole(OwnAccountRequest $request, string $storeId, string $roleId, DeleteStoreRoleCommand $command): Response
    {
        $command->deleteStoreRole($request->authenticatedUser(), $storeId, $roleId);

        return response()->noContent();
    }

    public function members(OwnAccountRequest $request, string $storeId, ListStoreMembersQuery $query): JsonResponse
    {
        $members = $query->listStoreMembers($request->authenticatedUser(), $storeId);

        return response()->json(['data' => $members->map(StoreManagementResource::member)->values()]);
    }

    public function invite(StoreMemberRequest $request, string $storeId, InviteStoreMemberCommand $command): JsonResponse
    {
        [$invitation, $token] = $command->inviteStoreMember($request->authenticatedUser(), $storeId, $request->validated('roleId'), $request->validated('email'));

        return response()->json(['data' => ['id' => $invitation->id, 'token' => $token, 'expiresAt' => $invitation->expires_at->toISOString()]], 201);
    }

    public function accept(StoreInvitationRequest $request, AcceptStoreInvitationCommand $command): JsonResponse
    {
        $member = $command->acceptStoreInvitation($request->authenticatedUser(), null, $request->validated('token'));

        return response()->json(['data' => StoreManagementResource::member($member)]);
    }

    public function acceptForStore(StoreInvitationRequest $request, string $storeId, AcceptStoreInvitationCommand $command): JsonResponse
    {
        $member = $command->acceptStoreInvitation($request->authenticatedUser(), $storeId, $request->validated('token'));

        return response()->json(['data' => StoreManagementResource::member($member)]);
    }

    public function change(StoreMemberRoleRequest $request, string $storeId, string $memberId, ChangeStoreMemberCommand $command): JsonResponse
    {
        $member = $command->changeStoreMember($request->authenticatedUser(), $storeId, $memberId, $request->validated('roleId'));

        return response()->json(['data' => StoreManagementResource::member($member)]);
    }

    public function remove(OwnAccountRequest $request, string $storeId, string $memberId, ChangeStoreMemberCommand $command): JsonResponse
    {
        $member = $command->changeStoreMember($request->authenticatedUser(), $storeId, $memberId, null);

        return response()->json(['data' => StoreManagementResource::member($member)]);
    }

    private function saveRole(StoreRoleRequest $request, string $storeId, ?string $roleId, SaveStoreRoleCommand $command): JsonResponse
    {
        $role = $command->saveStoreRole($request->authenticatedUser(), $storeId, $roleId, $request->validated('name'), $request->validated('permissions'));

        return response()->json(['data' => StoreManagementResource::role($role)], $roleId === null ? 201 : 200);
    }
}
