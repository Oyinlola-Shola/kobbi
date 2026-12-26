<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\User;
use App\Services\Escrow\Commands\ReleaseEligibleOrderEscrowCommand;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;

final readonly class ResolveOrderDisputeForSellerCommand
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes, private OrderFulfilmentRepositoryInterface $fulfilment,
        private PaymentSettlementRepositoryInterface $orders, private OrderRepositoryInterface $transitions,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post, private ReleaseEligibleOrderEscrowCommand $release) {}

    public function resolveOrderDisputeForSeller(User $actor, string $disputeId, string $reason): array
    {
        $this->disputes->authorizeResolver($actor);

        return $this->fulfilment->transaction(function () use ($actor, $disputeId, $reason): array {
            $dispute = $this->disputes->lock($disputeId);
            $order = $this->orders->lockOrder($dispute->order_id);
            $escrow = $this->fulfilment->lockEscrow($order->id);
            if ($dispute->status !== 'open' || $order->status !== OrderStatus::Disputed || $escrow?->status !== 'held') {
                throw new RequestConflictException();
            }
            if ((int) $escrow->locked_minor > 0) {
                $accounts = $this->wallets->provisionWallet($order->store_id, $order->currency)->accounts
                    ->keyBy(fn ($account) => $account->type->value);
                $amount = Money::fromMinorUnits((int) $escrow->locked_minor, $order->currency);
                $this->post->postLedgerTransaction('dispute-release:'.$disputeId, 'dispute-release:'.$disputeId, [
                    new LedgerPostingLine($accounts[LedgerAccountType::DisputeHold->value]->id, LedgerEntrySide::Debit, $amount),
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreLocked->value]->id, LedgerEntrySide::Credit, $amount),
                ]);
            }
            $this->disputes->resolveForSeller($actor, $disputeId, $reason);
            $this->transitions->transition($order, OrderStatus::from($dispute->previous_status), $actor->id);
            $this->release->releaseEligibleOrderEscrow($order->id);

            return ['id' => $disputeId, 'status' => 'seller_resolved'];
        });
    }
}
