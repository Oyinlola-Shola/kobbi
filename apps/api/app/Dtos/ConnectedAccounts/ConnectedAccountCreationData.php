<?php

declare(strict_types=1);

namespace App\Dtos\ConnectedAccounts;

final readonly class ConnectedAccountCreationData
{
    public function __construct(
        public string $storeId,
        public string $storeDisplayName,
        public string $contactEmailAddress,
        public string $countryCode,
    ) {
    }
}
