<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Administration;

use App\Enums\PlatformPermission;
use App\Enums\PlatformRole;
use App\Models\PlatformUserPermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AdministrationReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_administration_reads_require_platform_permissions_and_return_scoped_metrics(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Admin])->save();
        PlatformUserPermission::query()->create(['user_id' => $admin->id,
            'permission' => PlatformPermission::UsersInspect->value, 'granted_by_user_id' => $admin->id]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/administration/dashboard')->assertForbidden();
        $this->getJson('/api/v1/administration/users')->assertForbidden();
        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/administration/dashboard')->assertOk()
            ->assertJsonPath('data.permissions.0', 'users.inspect')->assertJsonMissingPath('data.metrics.stores');
        $this->getJson('/api/v1/administration/users')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/administration/stores')->assertForbidden();
        $this->getJson('/api/v1/administration/audit-logs')->assertForbidden();
        $this->getJson('/api/v1/administration/ledger/transactions')->assertForbidden();
        $this->getJson('/api/v1/administration/reconciliation')->assertForbidden();
        $this->getJson('/api/v1/administration/escrow-balances')->assertForbidden();
        PlatformUserPermission::query()->create(['user_id' => $admin->id,
            'permission' => PlatformPermission::FinanceRead->value, 'granted_by_user_id' => $admin->id]);
        $this->getJson('/api/v1/administration/ledger/transactions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/administration/reconciliation')->assertOk()->assertJsonCount(0, 'data');
        app(\App\Interfaces\PlatformEscrowBalanceRepositoryInterface::class)->record('NGN', 100, 90, 10, 0, 'settling');
        $this->getJson('/api/v1/administration/escrow-balances')->assertOk()
            ->assertJsonPath('data.0.heldMinor', 100)->assertJsonPath('data.0.status', 'settling');
        app(\App\Interfaces\MarketplacePaymentRepositoryInterface::class)->receive(
            new \App\Dtos\Payments\ProviderWebhookEvent('evt_open', 'dispute.created', now()->toDateTimeImmutable(),
                null, ['dispute_id' => 'dsp_open', 'charge_id' => 'ch_open']),
        );
        $this->getJson('/api/v1/administration/reconciliation')->assertOk()
            ->assertJsonPath('data.0.disputeReference', 'dsp_open')->assertJsonPath('data.0.chargeReference', 'ch_open');
    }
}
