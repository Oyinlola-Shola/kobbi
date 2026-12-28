<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Dtos\ConnectedAccounts\ConnectedAccountCreationData;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsStoreAccountProvidersTest extends TestCase
{
    private const string STORE_ACCOUNT = 'acct_3Wq8ZfT1yHnJ5sVe';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_kobbi_test',
        ]);
        Http::preventStrayRequests();
    }

    public function test_store_accounts_receive_escrow_transfers_with_platform_responsibilities(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/accounts' => Http::response(['id' => self::STORE_ACCOUNT], 201)]);

        $createdConnectedAccount = $this->app->make(ConnectedAccountProviderInterface::class)->createStoreConnectedAccount(
            new ConnectedAccountCreationData('store-1', 'Alpha Fashion', 'owner@alpha.example', 'NG'),
        );

        $this->assertSame(self::STORE_ACCOUNT, $createdConnectedAccount->storeConnectedAccountReference);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'kobbi-store-account-store-1')
            && $request['dashboard'] === 'none'
            && $request['responsibilities'] === ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']]
            && array_keys($request['capabilities']) === ['payouts']);
    }

    public function test_virtual_account_capability_is_requested_only_when_enabled(): void
    {
        config(['kobbi.commerce.virtual_accounts_enabled' => true]);
        Http::fake(['sandbox-api.bachs.io/v1/accounts' => Http::response(['id' => self::STORE_ACCOUNT], 201)]);
        $this->app->make(ConnectedAccountProviderInterface::class)->createStoreConnectedAccount(
            new ConnectedAccountCreationData('store-1', 'Alpha Fashion', 'owner@alpha.example', 'NG'),
        );
        Http::assertSent(fn (Request $request): bool => $request['capabilities'] === [
            'payouts' => ['requested' => true], 'ngn_virtual_accounts' => ['requested' => true],
        ]);
    }

    public function test_store_payouts_are_manual(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/balance_settings' => Http::response(['schedule_by_currency' => []])]);

        $this->app->make(ConnectedAccountProviderInterface::class)->disableAutomaticPayoutsForStore(self::STORE_ACCOUNT, ['NGN', 'USD']);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request['schedule_by_currency'] === ['NGN' => ['interval' => 'manual'], 'USD' => ['interval' => 'manual']]);
    }

    public function test_store_onboarding_links_use_bachs_hosted_onboarding(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/accounts/*/account-links' => Http::response([
            'url' => 'https://connect.bachs.io/onboarding/alnk_3b7e', 'expires_at' => '2026-12-12T10:00:00Z',
        ], 201)]);

        $onboardingLink = $this->app->make(ConnectedAccountProviderInterface::class)->createStoreOnboardingLink(
            self::STORE_ACCOUNT, 'https://kobbi.test/seller/onboarding/refresh', 'https://kobbi.test/seller/onboarding/return',
        );

        $this->assertSame('https://connect.bachs.io/onboarding/alnk_3b7e', $onboardingLink->onboardingUrl);
        Http::assertSent(fn (Request $request): bool => $request['type'] === 'payout_destination');
    }

    public function test_store_virtual_accounts_are_created_and_read_as_the_store_account(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/virtual-accounts*' => Http::response([
            'id' => 'va_8Hs2kQ4mZpXv', 'currency' => 'NGN', 'account_number' => '9902847361',
            'account_name' => 'Alpha Fashion', 'bank_name' => 'Nombank MFB', 'bank_code' => '090645', 'status' => 'active',
        ])]);

        $provisionedVirtualAccount = $this->app->make(VirtualAccountProviderInterface::class)->provisionStoreVirtualAccount(
            new VirtualAccountProvisioningData(self::STORE_ACCOUNT, 'NGN', '090645'),
        );

        $this->assertSame('9902847361', $provisionedVirtualAccount->accountNumber);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request['bank_code'] === '090645');
    }

    public function test_a_missing_store_virtual_account_is_reported_as_absent(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/virtual-accounts*' => Http::response(['detail' => 'Not found', 'error_code' => 'NOT_FOUND'], 404)]);

        $this->assertNull($this->app->make(VirtualAccountProviderInterface::class)->getStoreVirtualAccount(self::STORE_ACCOUNT, 'NGN'));
    }
}
