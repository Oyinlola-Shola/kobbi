<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Payments;

use App\Dtos\Payments\ProviderBalance;
use App\Interfaces\PlatformBalanceProviderInterface;
use App\Interfaces\PlatformEscrowBalanceRepositoryInterface;
use App\Services\Reconciliation\Commands\ReconcilePlatformEscrowBalancesCommand;
use App\Types\Money;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PlatformEscrowBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_stale_and_unavailable_snapshots_block_funding(): void
    {
        config(['payments.providers.bachs.platform_account_reference' => 'acct_platform']);
        $provider = \Mockery::mock(PlatformBalanceProviderInterface::class);
        $provider->shouldReceive('platformBalances')->with('acct_platform')->once()->andReturn([
            'NGN' => new ProviderBalance(Money::fromMinorUnits(100, 'NGN'), Money::zero('NGN'), Money::zero('NGN')),
        ]);
        $this->app->instance(PlatformBalanceProviderInterface::class, $provider);
        $repository = app(PlatformEscrowBalanceRepositoryInterface::class);
        $this->assertFalse($repository->isRecentlyFunded('NGN'));
        app(ReconcilePlatformEscrowBalancesCommand::class)->reconcilePlatformEscrowBalances();
        $this->assertTrue($repository->isRecentlyFunded('NGN'));
        $this->travel(11)->minutes();
        $this->assertFalse($repository->isRecentlyFunded('NGN'));
        $repository->record('NGN', 0, null, null, null, 'unavailable');
        $this->assertFalse($repository->isRecentlyFunded('NGN'));
    }

    public function test_a_negative_balance_in_another_currency_blocks_funding(): void
    {
        config(['payments.providers.bachs.platform_account_reference' => 'acct_platform']);
        $provider = \Mockery::mock(PlatformBalanceProviderInterface::class);
        $provider->shouldReceive('platformBalances')->once()->andReturn([
            'NGN' => new ProviderBalance(Money::fromMinorUnits(100, 'NGN'), Money::zero('NGN'), Money::zero('NGN')),
            'USD' => new ProviderBalance(Money::fromMinorUnits(-1, 'USD'), Money::zero('USD'), Money::zero('USD')),
        ]);
        $this->app->instance(PlatformBalanceProviderInterface::class, $provider);
        app(ReconcilePlatformEscrowBalancesCommand::class)->reconcilePlatformEscrowBalances();
        $this->assertFalse(app(PlatformEscrowBalanceRepositoryInterface::class)->isRecentlyFunded('NGN'));
    }

    public function test_balance_snapshots_cannot_be_modified(): void
    {
        app(PlatformEscrowBalanceRepositoryInterface::class)->record('NGN', 0, 100, 0, 0, 'covered');
        $this->expectException(QueryException::class);
        DB::table('platform_escrow_balance_snapshots')->update(['held_minor' => 1]);
    }
}
