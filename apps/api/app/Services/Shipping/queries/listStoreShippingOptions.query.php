<?php

declare(strict_types=1);

namespace App\Services\Shipping\Queries;

use App\Interfaces\ShippingOptionRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListStoreShippingOptionsQuery
{
    public function __construct(private ShippingOptionRepositoryInterface $repository) {}

    public function listStoreShippingOptions(User $user, string $storeId): Collection
    {
        return $this->repository->listForStore($user, $storeId);
    }
}
