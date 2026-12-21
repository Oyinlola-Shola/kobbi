<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Models\StoreMemberInvitation;
use App\Resources\StoreMemberCollection;
use App\Resources\StoreMemberResource;
use App\Services\StoreMembers\Commands\AcceptStoreMemberInvitationCommand;
use App\Services\StoreMembers\Commands\ChangeStoreMemberRoleCommand;
use App\Services\StoreMembers\Commands\CreateStoreMemberInvitationCommand;
use App\Services\StoreMembers\Commands\RemoveStoreMemberCommand;
use App\Services\StoreMembers\Queries\GetStoreMembersQuery;
use App\Validators\AcceptStoreMemberInvitationRequest;
use App\Validators\ChangeStoreMemberRoleRequest;
use App\Validators\InviteStoreMemberRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class StoreMemberController extends Controller
{
    public function index(Store $store, GetStoreMembersQuery $query): StoreMemberCollection
    {
        Gate::authorize('hasPermission', [$store, StorePermission::MembersManage]);

        return new StoreMemberCollection($query->getStoreMembers($store->id));
    }

    public function updateRole(
        ChangeStoreMemberRoleRequest $request,
        Store $store,
        string $member,
        ChangeStoreMemberRoleCommand $command,
    ): StoreMemberResource {
        $role = $request->validated('role');
        Gate::authorize('assignMemberRole', [$store, $role]);

        return new StoreMemberResource($command->changeStoreMemberRole($store->id, $member, $role));
    }

    public function destroy(Store $store, string $member, RemoveStoreMemberCommand $command): Response
    {
        Gate::authorize('hasPermission', [$store, StorePermission::MembersManage]);
        $command->removeStoreMember($store->id, $member);

        return response()->noContent();
    }

    public function invite(
        InviteStoreMemberRequest $request,
        Store $store,
        CreateStoreMemberInvitationCommand $command,
    ): JsonResponse {
        $data = $request->validated();
        $role = $data['role'];
        Gate::authorize('assignMemberRole', [$store, $role]);
        $invitation = $command->createStoreMemberInvitation(
            $store->id,
            $request->authenticatedUser(),
            $data['email'],
            $role,
        );

        return response()->json(['data' => $this->invitationData($invitation)], 202);
    }

    public function acceptInvitation(
        AcceptStoreMemberInvitationRequest $request,
        Store $store,
        AcceptStoreMemberInvitationCommand $command,
    ): JsonResponse {
        $member = $command->acceptStoreMemberInvitation(
            $store->id,
            $request->authenticatedUser(),
            $request->validated('token'),
        );

        return response()->json(['data' => (new StoreMemberResource($member))->resolve($request)]);
    }

    private function invitationData(StoreMemberInvitation $invitation): array
    {
        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'role' => $invitation->role,
            'expiresAt' => $invitation->expires_at?->toIso8601String(),
        ];
    }
}
