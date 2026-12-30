<?php

declare(strict_types=1);

namespace App\Services\Advertising\Commands;

use App\Configs\AdvertisingConfiguration;
use App\Configs\PaymentRedirectConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Errors\RequestConflictException;
use App\Interfaces\AdvertisingCheckoutRepositoryInterface;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\StoreBillingProviderInterface;
use App\Models\User;
use App\Types\Money;
use App\Utils\SecureRedirectUrl;
use Illuminate\Support\Carbon;

final readonly class StartAdvertisingCheckoutCommand
{
    public function __construct(private AdvertisingPlacementRepositoryInterface $placements,
        private AdvertisingCheckoutRepositoryInterface $checkouts, private AdvertisingConfiguration $configuration,
        private StoreBillingProviderInterface $provider, private PaymentRedirectConfiguration $redirects) {}

    public function startAdvertisingCheckout(User $actor, string $storeId, string $campaignId, int $amount, string $key): object
    {
        $key = hash('sha256', $storeId.':'.$key);
        $checkout = $this->placements->transaction(function () use ($actor, $storeId, $campaignId, $amount, $key): object {
            $this->placements->authorizeFunding($actor, $storeId);
            $campaign = $this->placements->lockCampaign($campaignId, $storeId);
            $existing = $this->checkouts->findByKey($key);
            if ($existing !== null) {
                if ($existing->campaign_id !== $campaignId || (int) $existing->amount_minor !== $amount) {
                    throw new RequestConflictException();
                }

                return $existing;
            }
            $maximum = $this->configuration->maximumBudget();
            if (! $this->configuration->enabled() || $maximum === null || ! $this->placements->eligible($campaign)
                || $amount <= 0 || $amount > min($campaign->budget_minor, $maximum) - $campaign->funded_minor
                    - $this->placements->reservedCheckoutAmount($campaignId)) {
                throw new RequestConflictException();
            }

            return $this->checkouts->claim($actor, $campaign, $amount, $key);
        });
        if ($checkout->status !== 'initializing') {
            return $checkout;
        }
        if (Carbon::parse($checkout->created_at)->addHours(BachsProtocolConstants::IDEMPOTENCY_WINDOW_HOURS)->isPast()) {
            throw new RequestConflictException();
        }
        $result = $this->provider->initializePlatformPayment($checkout->id,
            Money::fromMinorUnits((int) $checkout->amount_minor, $checkout->currency), $actor->email,
            $this->redirects->url('success'), $this->redirects->url('cancel'));

        return $this->checkouts->saveCheckout($checkout->id, $result->providerCheckoutReference,
            SecureRedirectUrl::validate($result->paymentRedirectUrl));
    }
}
