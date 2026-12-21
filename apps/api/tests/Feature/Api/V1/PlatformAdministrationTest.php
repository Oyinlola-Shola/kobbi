<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\PlatformPermission;
use App\Models\User;
use App\Interfaces\RiskHoldRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PlatformAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_disputes_require_explicit_platform_permission(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/administration/disputes')->assertForbidden();
        DB::table('platform_user_permissions')->insert(['user_id' => $user->id,
            'permission' => PlatformPermission::DisputesView->value, 'created_at' => now()]);
        $this->getJson('/api/v1/administration/disputes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/administration/disputes/00000000-0000-0000-0000-000000000001')->assertNotFound();
    }
    public function test_risk_holds_require_permission_and_preserve_clearance_history(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Risk store'])->assertCreated()->json('data.id');
        $url = '/api/v1/administration/stores/'.$store.'/risk-holds';
        $this->postJson($url, ['reason' => 'Review required'])->assertForbidden();
        DB::table('platform_user_permissions')->insert(['user_id' => $admin->id,
            'permission' => PlatformPermission::RiskManage->value, 'created_at' => now()]);
        $id = $this->postJson($url, ['reason' => 'Review required'])->assertCreated()->json('data.id');
        $risk = app(RiskHoldRepositoryInterface::class);
        $this->assertTrue($risk->hasActiveRiskHold($store, null));
        $this->postJson($url.'/'.$id.'/clear', ['reason' => 'Review completed'])->assertOk();
        $this->assertFalse($risk->hasActiveRiskHold($store, null));
        $this->assertDatabaseHas('risk_holds', ['id' => $id, 'cleared_by' => $admin->id, 'clearance_reason' => 'Review completed']);
    }
}
