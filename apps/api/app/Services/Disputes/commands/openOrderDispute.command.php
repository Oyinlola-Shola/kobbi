<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Interfaces\EscrowTransferRepositoryInterface;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Support\Str;

final readonly class OpenOrderDisputeCommand
{
    public function __construct(private OrderRepositoryInterface $orders, private OrderFulfilmentRepositoryInterface $fulfilment,
        private OrderDisputeRepositoryInterface $disputes, private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post, private EscrowTransferRepositoryInterface $transfers) {}

    public function openOrderDispute(User $buyer, string $orderId, string $reason): array
    {
        return $this->fulfilment->transaction(function () use ($buyer, $orderId, $reason): array {
            $order = $this->orders->buyerOrder($buyer, $orderId, true);
            $escrow = $this->fulfilment->lockEscrow($orderId);
            if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Dispatched, OrderStatus::Delivered, OrderStatus::ReceiptConfirmed], true)
                || $escrow === null || in_array($this->transfers->transfer($escrow->id)?->status, ['submitted', 'paid', 'review'], true) || $escrow->status !== 'held' || $this->fulfilment->hasOpenDispute($orderId)) {
                throw new RequestConflictException();
            }
            $id = (string) Str::uuid();
            if ((int) $escrow->locked_minor > 0) {
                $accounts = $this->wallets->provisionWallet($order->store_id, $order->currency)->accounts
                    ->keyBy(fn ($account) => $account->type->value);
                $amount = Money::fromMinorUnits((int) $escrow->locked_minor, $order->currency);
                $this->post->postLedgerTransaction('dispute-hold:'.$id, 'dispute-hold:'.$id, [
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreLocked->value]->id, LedgerEntrySide::Debit, $amount),
                    new LedgerPostingLine($accounts[LedgerAccountType::DisputeHold->value]->id, LedgerEntrySide::Credit, $amount),
                ]);
            }
            $result = $this->disputes->create($id, $orderId, $buyer->id, $reason, $order->status->value);
            $this->orders->transition($order, OrderStatus::Disputed, $buyer->id);

            return $result;
        });
    }
}
