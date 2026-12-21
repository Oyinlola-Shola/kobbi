<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Errors\PaymentProviderFundsNotYetSettledException;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Types\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsStoreMoneyMovementProvidersTest extends TestCase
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

    public function test_processing_fees_paid_by_kobbi_are_recovered_from_the_store_account(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/transfers' => Http::response(['id' => 'tr_8c1e04a7b93f', 'status' => 'paid', 'amount' => '22.51', 'currency' => 'NGN', 'source' => self::STORE_ACCOUNT, 'destination' => 'platform', 'transfer_group' => 'order-1', 'metadata' => ['kobbi_transfer_reference' => 'PROCESSING-FEE-ch_1a2b3c4d5e6f']], 201)]);

        $completedFundsTransfer = $this->app->make(FundsTransferProviderInterface::class)->recoverFundsFromStoreToPlatform(
            $this->processingFeeRecoveryData(),
        );

        $this->assertSame('tr_8c1e04a7b93f', $completedFundsTransfer->providerTransferReference);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request->hasHeader('Idempotency-Key', 'kobbi-transfer-PROCESSING-FEE-ch_1a2b3c4d5e6f')
            && $request['destination'] === 'self'
            && $request['amount'] === '22.51'
            && $request['transfer_group'] === 'order-1');
    }

    public function test_funds_are_sent_from_the_platform_to_a_store_account(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/transfers' => Http::response(['id' => 'tr_refund_funding', 'status' => 'paid', 'amount' => '75.03', 'currency' => 'NGN', 'destination' => self::STORE_ACCOUNT, 'transfer_group' => 'order-1', 'metadata' => ['kobbi_transfer_reference' => 'REFUND-FUNDING-order-1']], 201)]);

        $this->app->make(FundsTransferProviderInterface::class)->sendFundsFromPlatformToStore(new StoreFundsTransferData(
            'REFUND-FUNDING-order-1', self::STORE_ACCOUNT, Money::fromMinorUnits(7_503, 'NGN'), 'order-1', 'Kobbi commission returned for refund',
        ));

        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('X-Account-Id')
            && $request['destination'] === self::STORE_ACCOUNT && $request['amount'] === '75.03');
    }

    public function test_a_transfer_before_the_charge_settles_is_reported_as_not_yet_settled(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/transfers' => Http::response(['detail' => 'Insufficient balance', 'error_code' => 'INSUFFICIENT_BALANCE'], 400)]);

        $this->expectException(PaymentProviderFundsNotYetSettledException::class);

        $this->app->make(FundsTransferProviderInterface::class)->recoverFundsFromStoreToPlatform($this->processingFeeRecoveryData());
    }

    public function test_seller_withdrawals_are_paid_out_as_the_store_account(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payouts' => Http::response(['id' => 'pay_4Xr9', 'status' => 'pending', 'amount' => '5000.00', 'currency' => 'NGN', 'source_currency' => 'NGN', 'fee' => '20.00', 'total_debited' => '5020.00', 'destination' => 'pd_7Kq2mNv4XbR9dLc0', 'reference' => 'WITHDRAWAL-0001'], 201)]);

        $createdPayout = $this->app->make(PayoutProviderInterface::class)->createConnectedAccountPayout(new ConnectedAccountPayoutData(
            'WITHDRAWAL-0001', self::STORE_ACCOUNT, 'pd_7Kq2mNv4XbR9dLc0', Money::fromMinorUnits(500_000, 'NGN'), 'Kobbi withdrawal',
        ));

        $this->assertSame('pending', $createdPayout->providerPayoutStatus);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request->hasHeader('Idempotency-Key', 'kobbi-payout-WITHDRAWAL-0001')
            && $request['destination'] === 'pd_7Kq2mNv4XbR9dLc0' && $request['amount'] === '5000.00');
    }

    private function processingFeeRecoveryData(): StoreFundsTransferData
    {
        return new StoreFundsTransferData(
            'PROCESSING-FEE-ch_1a2b3c4d5e6f', self::STORE_ACCOUNT, Money::fromMinorUnits(2_251, 'NGN'), 'order-1', 'BACHs processing fee for order order-1',
        );
    }
}
