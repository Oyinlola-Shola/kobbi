<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_or_list_stores(): void
    {
        $this->postJson('/api/v1/stores', ['name' => 'Guest Store'])
            ->assertUnauthorized()->assertApiErrorCode('AUTHENTICATION_REQUIRED');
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

        $this->postJson('/api/v1/stores', [])->assertUnprocessable()->assertApiValidationErrors(['name']);
        $this->postJson('/api/v1/stores', ['name' => ['not', 'a', 'string']])
            ->assertUnprocessable()->assertApiValidationErrors(['name']);
        $this->postJson('/api/v1/stores', [
            'name' => 'Spoofed Store',
            'ownerUserId' => User::factory()->create()->id,
        ])->assertUnprocessable()->assertApiValidationErrors(['ownerUserId']);
        $this->postJson('/api/v1/stores', [
            'name' => 'Spoofed Store',
            'publicationStatus' => 'published',
            'role' => StoreMemberRole::Owner->value,
            'connectedAccountId' => 'acct_spoofed',
            'verificationStatus' => 'verified',
        ])->assertUnprocessable()->assertApiValidationErrors([
            'publicationStatus', 'role', 'connectedAccountId', 'verificationStatus',
        ]);
        $this->postJson('/api/v1/stores', [
            'name' => 'Spoofed Store',
            'owner_user_id' => User::factory()->create()->id,
            'publication_status' => 'published',
            'is_verified' => true,
        ])->assertUnprocessable()->assertApiValidationErrors([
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
}
