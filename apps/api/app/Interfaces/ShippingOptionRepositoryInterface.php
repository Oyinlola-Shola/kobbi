<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\ShippingOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface ShippingOptionRepositoryInterface
{
    public function listForStore(User $user, string $storeId): Collection;

    public function save(User $user, string $storeId, ?string $optionId, array $attributes): ShippingOption;

    public function availableForCart(User $user, string $storeId): Collection;
}
