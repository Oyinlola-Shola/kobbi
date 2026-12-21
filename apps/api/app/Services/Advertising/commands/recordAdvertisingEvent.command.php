<?php

declare(strict_types=1);

namespace App\Services\Advertising\Commands;

use App\Interfaces\AdvertisingEventRepositoryInterface;

final readonly class RecordAdvertisingEventCommand
{
    public function __construct(private AdvertisingEventRepositoryInterface $events) {}

    public function recordAdvertisingEvent(array $data): array
    {
        return $this->events->recordAdvertisingEvent($data);
    }
}
