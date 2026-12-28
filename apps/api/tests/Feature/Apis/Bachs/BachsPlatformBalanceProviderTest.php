<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Errors\PaymentProviderResponseInvalidException;
use App\Interfaces\PlatformBalanceProviderInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsPlatformBalanceProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_test']);
        Http::preventStrayRequests();
    }

    public function test_platform_balances_are_scoped_and_signed_amounts_are_preserved(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/balances' => Http::response(['account_id' => 'acct_platform', 'balances' => [
            ['currency' => 'NGN', 'available_balance' => '-10.25', 'pending_balance' => '5.00', 'reserve_balance' => '1.00'],
        ]])]);
        $balances = app(PlatformBalanceProviderInterface::class)->platformBalances('acct_platform');
        $this->assertSame(-1025, $balances['NGN']->available->amountInMinorUnits);
        $this->assertSame(500, $balances['NGN']->pending->amountInMinorUnits);
        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('X-Account-Id'));
    }

    public function test_an_unsupported_balance_currency_fails_closed(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/balances' => Http::response(['account_id' => 'acct_platform', 'balances' => [
            ['currency' => 'EUR', 'available_balance' => '-1.00', 'pending_balance' => '0.00'],
        ]])]);
        $this->expectException(PaymentProviderResponseInvalidException::class);
        app(PlatformBalanceProviderInterface::class)->platformBalances('acct_platform');
    }

    public function test_a_different_platform_account_is_rejected(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/balances' => Http::response(['account_id' => 'acct_other', 'balances' => []])]);
        $this->expectException(PaymentProviderResponseInvalidException::class);
        app(PlatformBalanceProviderInterface::class)->platformBalances('acct_platform');
    }
}
