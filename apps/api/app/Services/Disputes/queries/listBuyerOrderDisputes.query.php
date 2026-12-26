<?php

declare(strict_types=1);

namespace App\Services\Disputes\Queries;

use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Models\User;

final readonly class ListBuyerOrderDisputesQuery
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes) {}

    public function listBuyerOrderDisputes(User $buyer, string $orderId): array
    {
        return $this->disputes->listBuyer($buyer, $orderId);
    }
}
