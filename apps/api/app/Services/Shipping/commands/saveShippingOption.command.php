<?php

declare(strict_types=1);

namespace App\Services\Shipping\Commands;

use App\Interfaces\ShippingOptionRepositoryInterface;
use App\Models\User;
use App\Models\ShippingOption;

final readonly class SaveShippingOptionCommand
{
    public function __construct(private ShippingOptionRepositoryInterface $repository) {}

    public function saveShippingOption(User $user, string $storeId, ?string $optionId, array $attributes): ShippingOption
    {
        return $this->repository->save($user, $storeId, $optionId, $attributes);
    }
}
