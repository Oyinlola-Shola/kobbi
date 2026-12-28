<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\ConnectedAccounts\ConnectedAccountCreationData;
use App\Dtos\ConnectedAccounts\ConnectedAccountOnboardingLink;
use App\Dtos\ConnectedAccounts\CreatedConnectedAccount;

interface ConnectedAccountProviderInterface
{
    public function createStoreConnectedAccount(ConnectedAccountCreationData $connectedAccountCreationData): CreatedConnectedAccount;

    public function createStoreOnboardingLink(
        string $storeConnectedAccountReference,
        string $refreshUrl,
        string $returnUrl,
    ): ConnectedAccountOnboardingLink;

    public function disableAutomaticPayoutsForStore(string $storeConnectedAccountReference, array $currencyCodes): void;

    public function getStoreAccountStatus(string $storeConnectedAccountReference): array;

    public function getPlatformPayoutSchedule(): array;

    public function getStorePayoutSchedule(string $storeConnectedAccountReference): array;
}
