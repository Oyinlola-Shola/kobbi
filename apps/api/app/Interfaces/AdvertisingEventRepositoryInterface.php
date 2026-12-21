<?php

declare(strict_types=1);

namespace App\Interfaces;

interface AdvertisingEventRepositoryInterface
{
    public function recordAdvertisingEvent(array $data): array;
}
