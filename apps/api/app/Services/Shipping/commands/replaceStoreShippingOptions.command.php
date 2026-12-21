<?php

declare(strict_types=1);

namespace App\Services\Shipping\Commands;

use App\Interfaces\ShippingOptionRepositoryInterface;

final readonly class ReplaceStoreShippingOptionsCommand
{
    public function __construct(private ShippingOptionRepositoryInterface $options) {}

    public function replaceStoreShippingOptions(string $storeId, array $options): array
    {
        return $this->options->replaceStoreShippingOptions($storeId, $options);
    }
}
