<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Dtos\ConnectedAccounts\ConnectedAccountCreationData;
use App\Dtos\FundsTransfers\ConnectedAccountFundsTransferData;
use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Exceptions\PaymentProviderFundsNotYetSettledException;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Types\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsConnectProvidersTest extends TestCase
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

    public function test_a_store_connected_account_requests_payouts_and_virtual_accounts(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/accounts' => Http::response(['id' => self::STORE_ACCOUNT], 201)]);

        $createdConnectedAccount = $this->app->make(ConnectedAccountProviderInterface::class)->createStoreConnectedAccount(
            new ConnectedAccountCreationData('store-1', 'Alpha Fashion', 'owner@alpha.example', 'NG'),
        );

        $this->assertSame(self::STORE_ACCOUNT, $createdConnectedAccount->providerConnectedAccountReference);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'kobbi-store-account-store-1')
            && $request['capabilities'] === ['payouts' => ['requested' => true], 'ngn_virtual_accounts' => ['requested' => true]]
            && $request['display_name'] === 'Alpha Fashion');
    }

    public function test_store_virtual_accounts_are_created_and_read_as_the_store_account(): void
    {
        $virtualAccount = [
            'id' => 'va_8Hs2kQ4mZpXv', 'currency' => 'NGN', 'account_number' => '9902847361',
            'account_name' => 'Alpha Fashion', 'bank_name' => 'Nombank MFB', 'bank_code' => '090645', 'status' => 'active',
        ];
        Http::fake(['sandbox-api.bachs.io/v1/virtual-accounts*' => Http::response($virtualAccount)]);
        $virtualAccountProvider = $this->app->make(VirtualAccountProviderInterface::class);

        $provisionedVirtualAccount = $virtualAccountProvider->provisionStoreVirtualAccount(
            new VirtualAccountProvisioningData(self::STORE_ACCOUNT, 'NGN', '090645'),
        );

        $this->assertSame('9902847361', $provisionedVirtualAccount->accountNumber);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request->method() === 'POST' && $request['bank_code'] === '090645');
    }

    public function test_a_missing_store_virtual_account_is_reported_as_absent(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/virtual-accounts*' => Http::response(['detail' => 'Not found', 'error_code' => 'NOT_FOUND'], 404)]);

        $this->assertNull($this->app->make(VirtualAccountProviderInterface::class)->getStoreVirtualAccount(self::STORE_ACCOUNT, 'NGN'));
    }

    public function test_escrow_release_transfers_the_seller_share_with_a_deal_group(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/transfers' => Http::response(['id' => 'tr_8c1e04a7b93f', 'status' => 'paid'], 201)]);

        $completedFundsTransfer = $this->app->make(FundsTransferProviderInterface::class)->transferFundsToConnectedAccount(
            $this->sellerShareTransferData(),
        );

        $this->assertSame('tr_8c1e04a7b93f', $completedFundsTransfer->providerTransferReference);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'kobbi-transfer-ESCROW-RELEASE-order-1')
            && $request['destination'] === self::STORE_ACCOUNT
            && $request['amount'] === '240000.00'
            && $request['transfer_group'] === 'order-1');
    }

    public function test_a_transfer_before_settlement_is_reported_as_not_yet_settled(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/transfers' => Http::response(['detail' => 'Insufficient balance', 'error_code' => 'INSUFFICIENT_BALANCE'], 400)]);

        $this->expectException(PaymentProviderFundsNotYetSettledException::class);

        $this->app->make(FundsTransferProviderInterface::class)->transferFundsToConnectedAccount($this->sellerShareTransferData());
    }

    public function test_seller_withdrawals_are_paid_out_as_the_store_account(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payouts' => Http::response(['id' => 'po_5Hn2', 'status' => 'pending', 'amount' => '5000.00', 'currency' => 'NGN'], 201)]);

        $createdPayout = $this->app->make(PayoutProviderInterface::class)->createConnectedAccountPayout(new ConnectedAccountPayoutData(
            'WITHDRAWAL-0001', self::STORE_ACCOUNT, 'pd_7Kq2mNv4XbR9dLc0', Money::fromMinorUnits(500_000, 'NGN'), 'Kobbi withdrawal',
        ));

        $this->assertSame('pending', $createdPayout->providerPayoutStatus);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request->hasHeader('Idempotency-Key', 'kobbi-payout-WITHDRAWAL-0001')
            && $request['destination'] === 'pd_7Kq2mNv4XbR9dLc0' && $request['amount'] === '5000.00');
    }

    private function sellerShareTransferData(): ConnectedAccountFundsTransferData
    {
        return new ConnectedAccountFundsTransferData(
            'ESCROW-RELEASE-order-1', self::STORE_ACCOUNT, Money::fromMinorUnits(24_000_000, 'NGN'), 'order-1', 'Order order-1 seller share',
        );
    }
}
