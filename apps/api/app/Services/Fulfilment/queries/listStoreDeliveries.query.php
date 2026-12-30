<?php

declare(strict_types=1);

namespace App\Services\Fulfilment\Queries;

use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreDeliveriesQuery
{
    public function __construct(private OrderFulfilmentRepositoryInterface $fulfilment) {}

    public function listStoreDeliveries(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        return $this->fulfilment->deliveries($actor, $storeId, $perPage);
    }
}
