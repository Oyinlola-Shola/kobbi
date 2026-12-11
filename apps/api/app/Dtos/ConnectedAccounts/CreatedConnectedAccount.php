<?php

declare(strict_types=1);

namespace App\Dtos\ConnectedAccounts;

final readonly class CreatedConnectedAccount
{
    public function __construct(public string $providerConnectedAccountReference)
    {
    }
}
