<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreVirtualAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_virtual_accounts_are_masked_scoped_and_provisioned_only_when_enabled(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        DB::table('store_connected_accounts')->insert(['store_id' => $store->id, 'provider_account_reference' => 'acct_store',
            'provisioning_status' => 'provisioned', 'idempotency_key' => 'account-key', 'contact_email' => $owner->email,
            'display_name' => 'Store', 'country' => 'NG', 'created_at' => now(), 'updated_at' => now()]);
        $account = new ProvisionedVirtualAccount('va_test', 'NGN', '0123456789', 'Store', 'Bank', '058', 'active');
        $provider = \Mockery::mock(VirtualAccountProviderInterface::class);
        $provider->shouldReceive('getStoreVirtualAccount')->with('acct_store', 'NGN')->twice()->andReturn($account);
        $provider->shouldReceive('provisionStoreVirtualAccount')->once()->andReturn($account);
        $connected = \Mockery::mock(ConnectedAccountProviderInterface::class);
        $connected->shouldReceive('getStoreAccountStatus')->with('acct_store')->once()
            ->andReturn(['id' => 'acct_store', 'capabilities' => ['ngn_virtual_accounts' => ['status' => 'active']]]);
        $this->app->instance(VirtualAccountProviderInterface::class, $provider);
        $this->app->instance(ConnectedAccountProviderInterface::class, $connected);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/stores/$store->id/virtual-accounts")->assertNotFound();
        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/stores/$store->id/virtual-accounts")->assertOk()->assertJsonPath('data.accountNumber', '******6789');
        $this->getJson("/api/v1/stores/$store->id/virtual-accounts?details=1")->assertOk()->assertJsonPath('data.accountNumber', '0123456789');
        config(['kobbi.commerce.virtual_accounts_enabled' => false]);
        $this->postJson("/api/v1/stores/$store->id/virtual-accounts")->assertConflict();
        config(['kobbi.commerce.virtual_accounts_enabled' => true]);
        $this->postJson("/api/v1/stores/$store->id/virtual-accounts")->assertOk()->assertJsonPath('data.accountNumber', '******6789');
    }
}
