<?php

declare(strict_types=1);

namespace App\Services\Payments\Queries;

use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Models\MarketplacePayment;
use App\Models\User;

final readonly class GetMarketplacePaymentQuery
{
    public function __construct(private MarketplacePaymentRepositoryInterface $payments) {}

    public function getMarketplacePayment(User $buyer, string $paymentId): MarketplacePayment
    {
        return $this->payments->owned($buyer, $paymentId);
    }
}
