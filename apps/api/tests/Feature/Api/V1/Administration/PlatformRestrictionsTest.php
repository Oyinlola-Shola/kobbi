<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Administration;

use App\Enums\PlatformRole;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PlatformRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_restrictions_require_platform_authority_and_reauthentication_and_are_reversible(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        $buyer = User::factory()->create();
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store',
            'slug' => 'store', 'publication_status' => 'published']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $this->withoutMiddleware(ThrottleRequests::class);
        $payload = ['action' => 'restrict', 'reason' => 'Safety investigation', 'password' => 'password'];
        Sanctum::actingAs($buyer);
        $this->postJson("/api/v1/administration/users/$owner->id/restrictions", $payload)->assertForbidden();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/administration/users/$buyer->id/restrictions", [...$payload, 'password' => 'wrong'])
            ->assertUnprocessable();
        $this->postJson("/api/v1/administration/users/$admin->id/restrictions", $payload)->assertConflict();
        $this->postJson("/api/v1/administration/users/$buyer->id/restrictions", $payload)
            ->assertOk()->assertJsonPath('data.restricted', true);
        $this->postJson("/api/v1/administration/stores/$store->id/restrictions", $payload)->assertOk();
        $this->getJson('/api/v1/stores/store')->assertNotFound();
        Sanctum::actingAs($buyer);
        $this->getJson('/api/v1/users/me')->assertUnauthorized();
        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/stores/$store->id/settings")->assertNotFound();
        Sanctum::actingAs($admin);
        $lift = [...$payload, 'action' => 'lift', 'reason' => 'Investigation completed'];
        $this->postJson("/api/v1/administration/users/$buyer->id/restrictions", $lift)->assertOk();
        $this->postJson("/api/v1/administration/stores/$store->id/restrictions", $lift)->assertOk();
        $this->getJson('/api/v1/stores/store')->assertOk();
        $this->assertDatabaseCount('platform_admin_audit_logs', 4);
    }
}
