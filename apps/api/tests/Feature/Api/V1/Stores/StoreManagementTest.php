<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_owner_can_configure_roles_and_verified_members_can_accept(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $store = $this->store($owner, 'first');
        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/stores/$store->id/settings", ['timezone' => 'Africa/Lagos'])
            ->assertOk()->assertJsonPath('data.timezone', 'Africa/Lagos');
        $roleId = $this->postJson("/api/v1/stores/$store->id/roles", [
            'name' => 'Inventory', 'permissions' => ['inventory.manage'],
        ])->assertCreated()->json('data.id');
        $this->deleteJson("/api/v1/stores/$store->id/roles/$roleId")->assertNoContent();
        $roleId = $this->postJson("/api/v1/stores/$store->id/roles", [
            'name' => 'Inventory', 'permissions' => ['inventory.manage'],
        ])->assertCreated()->json('data.id');
        $token = $this->postJson("/api/v1/stores/$store->id/members/invitations", [
            'email' => $staff->email, 'roleId' => $roleId,
        ])->assertCreated()->json('data.token');
        $this->deleteJson("/api/v1/stores/$store->id/roles/$roleId")->assertConflict();
        $otherStore = $this->store($owner, 'other');
        Sanctum::actingAs($staff);
        $this->postJson("/api/v1/stores/$otherStore->id/members/invitations/accept", ['token' => $token])->assertNotFound();
        $memberId = $this->postJson("/api/v1/stores/$store->id/members/invitations/accept", ['token' => $token])
            ->assertOk()->assertJsonPath('data.roleId', $roleId)->json('data.id');
        $this->postJson('/api/v1/store-invitations/accept', ['token' => $token])->assertUnprocessable();
        $this->getJson("/api/v1/stores/$store->id/inventory")->assertOk();
        $this->getJson("/api/v1/stores/$store->id/products/drafts")->assertForbidden();
        Sanctum::actingAs($owner);
        $this->deleteJson("/api/v1/stores/$store->id/members/$memberId")
            ->assertOk()->assertJsonPath('data.status', 'inactive');
        Sanctum::actingAs($staff);
        $this->getJson("/api/v1/stores/$store->id/inventory")->assertNotFound();
    }

    public function test_members_cannot_access_other_stores_or_accept_another_email_invitation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $store = $this->store($owner, 'first');
        $otherStore = $this->store($other, 'second');
        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/stores/$otherStore->id/roles")->assertNotFound();
        $roleId = $this->postJson("/api/v1/stores/$store->id/roles", [
            'name' => 'Staff', 'permissions' => ['products.manage'],
        ])->assertCreated()->json('data.id');
        $token = $this->postJson("/api/v1/stores/$store->id/members/invitations", [
            'email' => $owner->email, 'roleId' => $roleId,
        ])->assertCreated()->json('data.token');
        Sanctum::actingAs($other);
        $this->postJson('/api/v1/store-invitations/accept', ['token' => $token])->assertUnprocessable();
    }

    public function test_staff_cannot_delegate_permissions_they_do_not_hold_or_change_the_owner(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $recipient = User::factory()->create();
        $store = $this->store($owner, 'delegation');
        Sanctum::actingAs($owner);
        $limitedRole = $this->postJson("/api/v1/stores/$store->id/roles", [
            'name' => 'Coordinator', 'permissions' => ['roles.manage', 'members.manage'],
        ])->assertCreated()->json('data.id');
        $financeRole = $this->postJson("/api/v1/stores/$store->id/roles", [
            'name' => 'Finance', 'permissions' => ['finance.manage'],
        ])->assertCreated()->json('data.id');
        $token = $this->postJson("/api/v1/stores/$store->id/members", [
            'email' => $staff->email, 'roleId' => $limitedRole,
        ])->assertCreated()->json('data.token');
        Sanctum::actingAs($staff);
        $this->postJson("/api/v1/stores/$store->id/members/invitations/accept", ['token' => $token])->assertOk();
        $this->postJson("/api/v1/stores/$store->id/roles", [
            'name' => 'Escalated', 'permissions' => ['finance.manage'],
        ])->assertForbidden();
        $this->patchJson("/api/v1/stores/$store->id/roles/$financeRole", [
            'name' => 'Changed', 'permissions' => ['members.manage'],
        ])->assertForbidden();
        $this->postJson("/api/v1/stores/$store->id/members", [
            'email' => $recipient->email, 'roleId' => $financeRole,
        ])->assertForbidden();
        $ownerMemberId = $store->memberships()->where('user_id', $owner->id)->firstOrFail()->id;
        $this->deleteJson("/api/v1/stores/$store->id/members/$ownerMemberId")->assertForbidden();
        $this->getJson('/api/v1/administration/dashboard')->assertForbidden();
        $this->assertDatabaseHas('store_roles', ['id' => $financeRole, 'name' => 'Finance']);
        $this->assertDatabaseHas('store_members', ['id' => $ownerMemberId, 'status' => 'active']);
    }

    private function store(User $owner, string $slug): Store
    {
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => $slug, 'slug' => $slug, 'publication_status' => 'draft',
        ]);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);

        return $store;
    }
}
