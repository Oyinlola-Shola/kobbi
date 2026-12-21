<?php

declare(strict_types=1);

namespace App\Interfaces;

interface ShippingOptionRepositoryInterface
{
    public function getStoreShippingOptions(string $storeId): array;

    public function replaceStoreShippingOptions(string $storeId, array $options): array;
}
