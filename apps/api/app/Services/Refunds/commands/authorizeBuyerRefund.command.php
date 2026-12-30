<?php

declare(strict_types=1);

namespace App\Services\Refunds\Commands;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Enums\RefundWorkflowStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Support\Str;

final readonly class AuthorizeBuyerRefundCommand
{
    public function __construct(private OrderRefundRepositoryInterface $refunds, private OrderDisputeRepositoryInterface $disputes,
        private OrderFulfilmentRepositoryInterface $fulfilment, private PaymentSettlementRepositoryInterface $orders,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post) {}

    public function authorizeBuyerRefund(User $actor, string $disputeId, string $reason): array
    {
        $this->disputes->authorizeResolver($actor);

        return $this->refunds->transaction(function () use ($actor, $disputeId, $reason): array {
            $dispute = $this->disputes->lock($disputeId);
            $existing = $this->refunds->forDispute($disputeId);
            if ($existing !== null) {
                if ($existing->reason !== $reason) {
                    throw new RequestConflictException();
                }

                return ['id' => $disputeId, 'refundId' => $existing->id, 'status' => $existing->status];
            }
            $order = $this->orders->lockOrder($dispute->order_id);
            $escrow = $this->fulfilment->lockEscrow($order->id);
            if ($dispute->status !== 'open' || $order->status !== OrderStatus::Disputed || $escrow?->status !== 'held'
                || $this->orders->hasProviderDispute($escrow->payment_id) || $escrow->fee_settled_at === null || (int) $escrow->locked_minor < 0
                || (int) $escrow->locked_minor > $order->total_minor - $order->commission_minor) {
                throw new RequestConflictException();
            }
            $id = (string) Str::uuid();
            $accounts = $this->wallets->provisionWallet($order->store_id, $order->currency)->accounts->keyBy(fn ($a) => $a->type->value);
            $payable = $this->wallets->platformAccount(LedgerAccountType::BuyerRefundPayable, $order->currency)->id;
            $money = fn (int $amount) => Money::fromMinorUnits($amount, $order->currency);
            $lines = [new LedgerPostingLine($payable, LedgerEntrySide::Credit, $money($order->total_minor))];
            if ((int) $escrow->locked_minor > 0) {
                $lines[] = new LedgerPostingLine($accounts[LedgerAccountType::DisputeHold->value]->id,
                    LedgerEntrySide::Debit, $money((int) $escrow->locked_minor));
            }
            $fee = $order->total_minor - $order->commission_minor - (int) $escrow->locked_minor;
            if ($fee > 0) {
                $lines[] = new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id,
                    LedgerEntrySide::Debit, $money($fee));
            }
            if ($order->commission_minor > 0) {
                $commission = $this->wallets->platformAccount(LedgerAccountType::PlatformCommission, $order->currency)->id;
                $lines[] = new LedgerPostingLine($commission, LedgerEntrySide::Debit, $money($order->commission_minor));
            }
            $transaction = $this->post->postLedgerTransaction('refund-obligation:'.$id, 'refund-obligation:'.$id, $lines);
            $status = $order->commission_minor > 0 ? RefundWorkflowStatus::FundingReady : RefundWorkflowStatus::RefundReady;
            $this->refunds->create(['id' => $id, 'order_id' => $order->id, 'dispute_id' => $disputeId,
                'payment_id' => $escrow->payment_id, 'actor_user_id' => $actor->id, 'reason' => $reason,
                'amount_minor' => $order->total_minor, 'commission_minor' => $order->commission_minor, 'currency' => $order->currency,
                'status' => $status->value, 'funding_reference' => 'KOBBI-RF-FUND-'.$id, 'obligation_transaction_id' => $transaction->id]);
            $this->refunds->markPending($disputeId, $actor, $reason, $escrow->id);

            return ['id' => $disputeId, 'refundId' => $id, 'status' => $status->value];
        });
    }
}
