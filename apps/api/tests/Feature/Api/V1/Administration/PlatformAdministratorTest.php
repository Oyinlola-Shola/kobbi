<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Administration;

use App\Enums\PlatformRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PlatformAdministratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmins_can_create_verified_administrators(): void
    {
        $superadmin = User::factory()->create();
        $superadmin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Admin])->save();
        $target = User::factory()->create();
        $path = '/api/v1/administration/administrators';
        $payload = ['userId' => $target->id, 'reason' => 'Support staffing', 'password' => 'password'];
        $this->postJson($path, $payload)->assertUnauthorized();
        Sanctum::actingAs($admin);
        $this->postJson($path, $payload)->assertForbidden();
        Sanctum::actingAs($superadmin);
        $this->postJson($path, [...$payload, 'password' => 'incorrect'])->assertUnprocessable();
        $this->postJson($path, $payload)->assertCreated()->assertJsonPath('data.id', $target->id);
        $this->postJson($path, $payload)->assertConflict();
        $this->assertSame(PlatformRole::Admin, $target->refresh()->platform_role);
        $this->assertDatabaseHas('platform_admin_audit_logs', ['actor_user_id' => $superadmin->id,
            'subject_user_id' => $target->id, 'action' => 'platform.administrator.created']);
        $this->getJson($path)->assertOk();
    }
}
