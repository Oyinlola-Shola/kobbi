<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Models\User;
use App\Utils\VirtualAccountResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreVirtualAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_permissions_control_virtual_account_access(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Finance store'])->assertCreated()->json('data.id');
        DB::table('store_connected_accounts')->insert(['store_id' => $store, 'provisioning_status' => 'provisioned',
            'provider_account_reference' => 'acct_test', 'idempotency_key' => 'account-'.$store,
            'contact_email' => $owner->email, 'display_name' => 'Finance store', 'country' => 'NG']);
        $account = new ProvisionedVirtualAccount('va_test', 'NGN', '1234567890', 'Finance store', 'Bank', '001', 'active');
        $provider = $this->mock(VirtualAccountProviderInterface::class);
        $provider->shouldReceive('getStoreVirtualAccount')->once()->with('acct_test', 'NGN')->andReturn($account);
        $provider->shouldReceive('provisionStoreVirtualAccount')->once()->andReturn($account);
        $url = '/api/v1/stores/'.$store.'/virtual-accounts';
        $this->getJson($url)->assertOk()->assertJsonPath('data.accountNumber', '1234567890');
        $this->postJson($url)->assertOk();
        $this->assertSame('****7890', VirtualAccountResponse::fromAccount($account, false)['accountNumber']);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson($url)->assertForbidden();
        $this->postJson($url)->assertForbidden();
    }
}
