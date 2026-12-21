<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePermission;
use App\Enums\StorePublicationStatus;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreMembers\Queries\VerifyStoreMemberHasPermissionQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_or_list_stores(): void
    {
        $this->postJson('/api/v1/stores', ['name' => 'Guest Store'])->assertUnauthorized();
        $this->getJson('/api/v1/users/me/stores')->assertUnauthorized();
        $this->assertDatabaseCount('stores', 0);
    }

    public function test_authenticated_user_creates_store_and_owner_membership(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores', ['name' => 'Ada Crafts'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ada Crafts')
            ->assertJsonPath('data.slug', 'ada-crafts')
            ->assertJsonPath('data.appearance.themeTemplate', 'classic')
            ->assertJsonPath('data.appearance.colorTheme', 'rosewater')
            ->assertJsonPath('data.publicationStatus', StorePublicationStatus::Draft->value)
            ->assertJsonMissingPath('data.ownerUserId')
            ->assertJsonMissingPath('data.connectedAccountId');

        $this->assertDatabaseHas('stores', [
            'owner_user_id' => $owner->id,
            'name' => 'Ada Crafts',
            'publication_status' => StorePublicationStatus::Draft->value,
        ]);
        $this->assertDatabaseHas('store_members', [
            'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner->value,
            'status' => StoreMemberStatus::Active->value,
        ]);
    }

    public function test_store_creation_rejects_missing_invalid_and_privileged_fields(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores', [])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->postJson('/api/v1/stores', ['name' => ['not', 'a', 'string']])
            ->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->postJson('/api/v1/stores', [
            'name' => 'Spoofed Store',
            'ownerUserId' => User::factory()->create()->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['ownerUserId']);
        $this->postJson('/api/v1/stores', [
            'name' => 'Spoofed Store',
            'publicationStatus' => 'published',
            'role' => StoreMemberRole::Owner->value,
            'connectedAccountId' => 'acct_spoofed',
            'verificationStatus' => 'verified',
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'publicationStatus', 'role', 'connectedAccountId', 'verificationStatus',
        ]);
        $this->postJson('/api/v1/stores', [
            'name' => 'Spoofed Store',
            'owner_user_id' => User::factory()->create()->id,
            'publication_status' => 'published',
            'is_verified' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'owner_user_id', 'publication_status', 'is_verified',
        ]);

        $this->assertDatabaseCount('stores', 0);
    }

    public function test_authenticated_user_can_only_list_stores_where_they_are_active_owner(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/stores', ['name' => 'My Store'])->assertCreated();

        Sanctum::actingAs($otherOwner);
        $this->postJson('/api/v1/stores', ['name' => 'Other Store'])->assertCreated();

        Sanctum::actingAs($owner);
        $response = $this->getJson('/api/v1/users/me/stores')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('My Store', $response->json('data.0.name'));
    }

    public function test_store_permissions_are_resolved_from_active_store_membership(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($owner);
        $storeId = $this->postJson('/api/v1/stores', ['name' => 'Permission Store'])
            ->assertCreated()->json('data.id');
        $query = app(VerifyStoreMemberHasPermissionQuery::class);
        $store = Store::query()->findOrFail($storeId);

        $this->assertTrue($query->verifyStoreMemberHasPermission($storeId, $owner, StorePermission::MembersManage));
        $this->assertTrue($query->verifyStoreMemberHasPermission($storeId, $owner, StorePermission::FinanceManage));
        $this->assertFalse($query->verifyStoreMemberHasPermission($storeId, $otherUser, StorePermission::MembersManage));
        $this->assertTrue(Gate::forUser($owner)->allows('hasPermission', [$store, StorePermission::MembersManage]));
        $this->assertFalse(Gate::forUser($otherUser)->allows('hasPermission', [$store, StorePermission::MembersManage]));

        DB::table('store_members')->where('store_id', $storeId)->where('user_id', $owner->id)
            ->update(['status' => StoreMemberStatus::Inactive->value]);
        $this->assertFalse($query->verifyStoreMemberHasPermission($storeId, $owner, StorePermission::MembersManage));
    }

    public function test_manager_role_grants_only_its_configured_permissions(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        Sanctum::actingAs($owner);
        $storeId = $this->postJson('/api/v1/stores', ['name' => 'Managed Store'])
            ->assertCreated()->json('data.id');
        DB::table('store_members')->insert([
            'id' => (string) Str::uuid(),
            'store_id' => $storeId,
            'user_id' => $manager->id,
            'role' => StoreMemberRole::Manager->value,
            'status' => StoreMemberStatus::Active->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $query = app(VerifyStoreMemberHasPermissionQuery::class);

        $this->assertTrue($query->verifyStoreMemberHasPermission($storeId, $manager, StorePermission::MembersManage));
        $this->assertFalse($query->verifyStoreMemberHasPermission($storeId, $manager, StorePermission::FinanceWithdraw));
    }

    public function test_settings_manager_can_read_and_update_store_name_but_not_publication_state(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $storeId = $this->postJson('/api/v1/stores', ['name' => 'Before Settings'])
            ->assertCreated()->json('data.id');

        $this->getJson('/api/v1/stores/'.$storeId.'/settings')->assertOk()
            ->assertJsonPath('data.name', 'Before Settings')
            ->assertJsonPath('data.publicationStatus', StorePublicationStatus::Draft->value);
        $this->patchJson('/api/v1/stores/'.$storeId.'/settings', [
            'name' => 'After Settings',
            'publicationStatus' => 'published',
        ])->assertUnprocessable()->assertJsonValidationErrors('publicationStatus');
        $this->patchJson('/api/v1/stores/'.$storeId.'/settings', ['name' => 'After Settings'])
            ->assertOk()->assertJsonPath('data.name', 'After Settings');

        $this->assertDatabaseHas('stores', [
            'id' => $storeId,
            'name' => 'After Settings',
            'publication_status' => StorePublicationStatus::Draft->value,
        ]);
    }

    public function test_store_settings_require_the_store_permission_and_hide_other_store_settings(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        Sanctum::actingAs($owner);
        $storeId = $this->postJson('/api/v1/stores', ['name' => 'Private Settings'])
            ->assertCreated()->json('data.id');
        Sanctum::actingAs($otherOwner);

        $this->getJson('/api/v1/stores/'.$storeId.'/settings')->assertForbidden();
        $this->patchJson('/api/v1/stores/'.$storeId.'/settings', ['name' => 'Hijack'])->assertForbidden();
        $this->assertDatabaseHas('stores', ['id' => $storeId, 'name' => 'Private Settings']);
    }

    public function test_store_member_listing_requires_members_manage_and_is_scoped(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($owner);
        $storeId = $this->postJson('/api/v1/stores', ['name' => 'Private Members'])
            ->assertCreated()->json('data.id');

        $this->getJson('/api/v1/stores/'.$storeId.'/members')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.userId', $owner->id)
            ->assertJsonPath('data.0.role', StoreMemberRole::Owner->value);

        Sanctum::actingAs($otherUser);
        $this->getJson('/api/v1/stores/'.$storeId.'/members')->assertForbidden();
    }
}
