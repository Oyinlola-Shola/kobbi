<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class InboxDeliveryConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function emailEnabled(): bool
    {
        return $this->configuration->get('kobbi.notifications.email_delivery_enabled') === true;
    }
}
