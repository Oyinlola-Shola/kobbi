<?php

declare(strict_types=1);

namespace App\Services\Shipping\Queries;

use App\Interfaces\ShippingOptionRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListCartDeliveryOptionsQuery
{
    public function __construct(private ShippingOptionRepositoryInterface $repository) {}

    public function listCartDeliveryOptions(User $user, string $storeId): Collection
    {
        return $this->repository->availableForCart($user, $storeId);
    }
}
