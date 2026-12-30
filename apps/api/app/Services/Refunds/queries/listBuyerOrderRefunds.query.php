<?php

declare(strict_types=1);

namespace App\Services\Refunds\Queries;

use App\Interfaces\OrderRefundRepositoryInterface;
use App\Models\User;

final readonly class ListBuyerOrderRefundsQuery
{
    public function __construct(private OrderRefundRepositoryInterface $refunds) {}

    public function listBuyerOrderRefunds(User $buyer, string $orderId): array
    {
        return $this->refunds->buyerList($buyer, $orderId);
    }
}
