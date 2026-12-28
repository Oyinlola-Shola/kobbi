<?php

declare(strict_types=1);

namespace App\Services\RiskManagement\Commands;

use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\EscrowTransferRepositoryInterface;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRiskHoldRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;

final readonly class UpdateOrderRiskHoldCommand
{
    public function __construct(private OrderRiskHoldRepositoryInterface $holds, private PaymentSettlementRepositoryInterface $orders,
        private AuthenticatorRepositoryInterface $authenticators, private VerifyCredentialsQuery $credentials,
        private VerifyAuthenticatorCommand $verify, private OrderFulfilmentRepositoryInterface $fulfilment,
        private EscrowTransferRepositoryInterface $transfers) {}

    public function updateOrderRiskHold(User $actor, string $orderId, bool $release, string $reason,
        #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): string
    {
        $this->holds->authorize($actor);

        return $this->authenticators->withUserLock($actor, function () use ($actor, $orderId, $release, $reason, $password, $code): string {
            $current = $this->credentials->verifyCredentials($actor->email, $password);
            $this->verify->verifyAuthenticator($current, $code);

            return $this->holds->transaction(function () use ($current, $orderId, $release, $reason): string {
                $this->holds->authorize($current);
                $order = $this->orders->lockOrder($orderId);
                if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Dispatched, OrderStatus::Delivered,
                    OrderStatus::ReceiptConfirmed, OrderStatus::Disputed], true)) {
                    throw new RequestConflictException();
                }

                $escrow = $this->fulfilment->lockEscrow($orderId);
                if (! $release && $escrow !== null && in_array($this->transfers->transfer($escrow->id)?->status, ['submitted', 'paid', 'review'], true)) {
                    throw new RequestConflictException();
                }

                return $release ? $this->holds->release($current, $orderId, $reason) : $this->holds->place($current, $orderId, $reason);
            });
        });
    }
}
