<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Store;
use App\Models\User;
use App\Services\Stores\Commands\CreateStoreCommand;
use App\Services\Stores\Dtos\CreateStoreData;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

trait SellerVerificationFixtures
{
    private function configureSellerProvider(): void
    {
        config([
            'payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_test',
            'payments.providers.bachs.onboarding_refresh_url' => 'https://kobbi.test/refresh',
            'payments.providers.bachs.onboarding_return_url' => 'https://kobbi.test/return',
        ]);
        Http::preventStrayRequests();
    }

    private function createOwnedStore(User $owner): Store
    {
        return $this->app->make(CreateStoreCommand::class)->createStore($owner, new CreateStoreData('Seller Store'));
    }

    private function fakeSellerProvider(string $capabilityStatus = 'active', string $interval = 'manual', bool $safe = true, string $platformInterval = 'manual'): void
    {
        $scheduleApplied = false;
        Http::fake(function (Request $request) use ($capabilityStatus, $interval, $safe, $platformInterval, &$scheduleApplied) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/v1/accounts' && $request->method() === 'POST') {
                return Http::response(['id' => 'acct_seller'], 201);
            }

            if ($path === '/v1/balance_settings') {
                if (! $request->hasHeader('X-Account-Id')) {
                    return Http::response(['schedule_by_currency' => ['NGN' => ['interval' => $platformInterval]]]);
                }
                if ($request->method() === 'POST') {
                    $scheduleApplied = true;
                }

                $currentInterval = $scheduleApplied ? $interval : 'daily';

                return Http::response(['schedule_by_currency' => ['NGN' => ['interval' => $currentInterval]]]);
            }

            if ($path === '/v1/accounts/acct_seller') {
                return Http::response([
                    'id' => 'acct_seller',
                    'capabilities' => [
                        'ngn_card_payments' => ['status' => $capabilityStatus],
                        'ngn_bank_transfer_payments' => ['status' => $capabilityStatus],
                        'payouts' => ['status' => $capabilityStatus],
                        'platform_transfers' => ['status' => $capabilityStatus],
                    ],
                    'responsibilities' => ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']],
                    'dashboard_features' => ['payout_schedule' => ! $safe, 'manual_payouts' => false, 'change_payout_destination' => false, 'refunds' => false],
                ]);
            }

            if ($path === '/v1/accounts/acct_seller/account-links') {
                return Http::response(['url' => 'https://connect.bachs.io/link', 'expires_at' => '2026-12-14T16:00:00Z']);
            }

            throw new \LogicException('Unexpected BACHs request: '.$request->url());
        });
    }
}
