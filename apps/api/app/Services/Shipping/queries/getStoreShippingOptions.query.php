<?php

declare(strict_types=1);

namespace App\Services\Shipping\Queries;

use App\Interfaces\ShippingOptionRepositoryInterface;

final readonly class GetStoreShippingOptionsQuery
{
    public function __construct(private ShippingOptionRepositoryInterface $options) {}

    public function getStoreShippingOptions(string $storeId): array
    {
        return $this->options->getStoreShippingOptions($storeId);
    }
}
