<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_change_and_remove_a_store_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $storeId = $this->createStore($owner);
        $memberId = $this->addMember($storeId, $member, StoreMemberRole::Manager);
        Sanctum::actingAs($owner);

        $this->patchJson($this->memberEndpoint($storeId, $memberId), [
            'role' => StoreMemberRole::InventoryManager->value,
        ])->assertOk()->assertJsonPath('data.role', StoreMemberRole::InventoryManager->value);
        $this->deleteJson($this->memberEndpoint($storeId, $memberId))->assertNoContent();
        $this->assertDatabaseHas('store_members', [
            'id' => $memberId,
            'role' => StoreMemberRole::InventoryManager->value,
            'status' => StoreMemberStatus::Inactive->value,
        ]);
    }

    public function test_manager_cannot_assign_a_role_with_permissions_they_do_not_have(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $target = User::factory()->create();
        $storeId = $this->createStore($owner);
        $this->addMember($storeId, $manager, StoreMemberRole::Manager);
        $targetMembershipId = $this->addMember($storeId, $target, StoreMemberRole::InventoryManager);
        Sanctum::actingAs($manager);

        $this->patchJson($this->memberEndpoint($storeId, $targetMembershipId), [
            'role' => StoreMemberRole::FinanceManager->value,
        ])->assertForbidden();
        $this->assertDatabaseHas('store_members', [
            'id' => $targetMembershipId,
            'role' => StoreMemberRole::InventoryManager->value,
        ]);
    }

    public function test_member_manager_can_read_store_scoped_role_permissions(): void
    {
        $owner = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/stores/'.$storeId.'/roles')->assertOk()
            ->assertJsonFragment([
                'name' => StoreMemberRole::FinanceManager->value,
                'isSystem' => true,
                'permissions' => ['finance.view', 'finance.withdraw'],
            ])
            ->assertJsonMissingPath('data.0.storeId');
    }

    public function test_store_role_permissions_are_not_visible_to_another_store_member(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $storeId = $this->createStore($owner);
        $otherStoreId = $this->createStore($otherOwner);
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/stores/'.$otherStoreId.'/roles')->assertForbidden();
    }

    public function test_custom_role_can_be_created_updated_assigned_and_protected_from_deletion(): void
    {
        RateLimiter::for('authenticated-api', fn () => Limit::none());
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);
        $roleUrl = '/api/v1/stores/'.$storeId.'/roles';

        $this->postJson($roleUrl, ['name' => 'auditor', 'permissions' => ['finance.view']])
            ->assertCreated()->assertJsonPath('data.name', 'auditor')
            ->assertJsonPath('data.isSystem', false)->assertJsonPath('data.permissions.0', 'finance.view');
        $memberId = $this->addMember($storeId, $member, StoreMemberRole::InventoryManager);
        $this->patchJson($this->memberEndpoint($storeId, $memberId), ['role' => 'auditor'])
            ->assertOk()->assertJsonPath('data.role', 'auditor');
        $this->patchJson($roleUrl.'/auditor', [
            'name' => 'finance_auditor', 'permissions' => ['finance.view', 'finance.withdraw'],
        ])->assertOk()->assertJsonPath('data.name', 'finance_auditor');
        $this->deleteJson($roleUrl.'/finance_auditor')->assertStatus(409)
            ->assertJsonPath('error.code', 'STORE_ROLE_PROTECTED');
        $this->deleteJson($roleUrl.'/owner')->assertStatus(409)
            ->assertJsonPath('error.code', 'STORE_ROLE_PROTECTED');
    }

    public function test_custom_role_cannot_grant_permissions_the_actor_does_not_have(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $storeId = $this->createStore($owner);
        $this->addMember($storeId, $manager, StoreMemberRole::Manager);
        Sanctum::actingAs($manager);

        $this->postJson('/api/v1/stores/'.$storeId.'/roles', [
            'name' => 'finance_auditor',
            'permissions' => ['finance.withdraw'],
        ])->assertForbidden();
        $this->assertDatabaseMissing('store_roles', ['store_id' => $storeId, 'name' => 'finance_auditor']);
    }

    public function test_store_owner_membership_cannot_be_changed_or_removed(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $storeId = $this->createStore($owner);
        $this->addMember($storeId, $manager, StoreMemberRole::Manager);
        $ownerMembershipId = DB::table('store_members')->where('store_id', $storeId)
            ->where('user_id', $owner->id)->value('id');
        Sanctum::actingAs($manager);

        $this->patchJson($this->memberEndpoint($storeId, $ownerMembershipId), [
            'role' => StoreMemberRole::InventoryManager->value,
        ])->assertStatus(409)->assertJsonPath('error.code', 'STORE_OWNER_MEMBERSHIP_PROTECTED');
        $this->deleteJson($this->memberEndpoint($storeId, $ownerMembershipId))
            ->assertStatus(409)->assertJsonPath('error.code', 'STORE_OWNER_MEMBERSHIP_PROTECTED');
        $this->assertDatabaseHas('store_members', [
            'id' => $ownerMembershipId,
            'role' => StoreMemberRole::Owner->value,
            'status' => StoreMemberStatus::Active->value,
        ]);
    }

    public function test_member_operations_cannot_target_another_store_membership(): void
    {
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();
        $member = User::factory()->create();
        $firstStoreId = $this->createStore($firstOwner);
        $secondStoreId = $this->createStore($secondOwner);
        $memberId = $this->addMember($secondStoreId, $member, StoreMemberRole::Manager);
        Sanctum::actingAs($firstOwner);

        $this->patchJson($this->memberEndpoint($firstStoreId, $memberId), [
            'role' => StoreMemberRole::InventoryManager->value,
        ])->assertNotFound();
        $this->deleteJson($this->memberEndpoint($firstStoreId, $memberId))->assertNotFound();
    }

    private function createStore(User $owner): string
    {
        Sanctum::actingAs($owner);

        return $this->postJson('/api/v1/stores', ['name' => 'Member Management Store'])
            ->assertCreated()->json('data.id');
    }

    private function addMember(string $storeId, User $user, StoreMemberRole $role): string
    {
        $id = (string) Str::uuid();
        DB::table('store_members')->insert([
            'id' => $id,
            'store_id' => $storeId,
            'user_id' => $user->id,
            'role' => $role->value,
            'status' => StoreMemberStatus::Active->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function memberEndpoint(string $storeId, string $memberId): string
    {
        return '/api/v1/stores/'.$storeId.'/members/'.$memberId;
    }
}
