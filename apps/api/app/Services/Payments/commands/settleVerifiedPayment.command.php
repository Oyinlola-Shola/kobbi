<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentCollectionModel;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\MarketplacePayment;
use App\Services\Inventory\Commands\CommitReservedStockForPaidOrderCommand;
use App\Services\Payments\FinalizeVerifiedPayment;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;

final readonly class SettleVerifiedPaymentCommand
{
    public function __construct(private PaymentSettlementRepositoryInterface $settlement, private MarketplacePaymentRepositoryInterface $payments,
        private OrderRepositoryInterface $orders, private UserRepositoryInterface $users, private WalletLedgerRepositoryInterface $wallets,
        private PostLedgerTransactionCommand $post, private CommitReservedStockForPaidOrderCommand $consume,
        private FinalizeVerifiedPayment $verification) {}

    public function settleVerifiedPayment(string $eventId, MarketplacePayment $payment, VerifiedPaymentTransaction $verified): void
    {
        $this->settlement->transaction(function () use ($eventId, $payment, $verified): void {
            $order = $this->settlement->lockOrder($payment->order_id);
            $current = $this->settlement->lockPayment($payment->id);
            $event = $this->settlement->lockEvent($eventId);
            if ($event === null || $event->status !== 'pending') {
                return;
            }
            if ($current->status === PaymentStatus::Verified) {
                $this->payments->completeEvent($eventId, 'processed');

                return;
            }
            if ($current->status === PaymentStatus::Review || $order->status !== OrderStatus::AwaitingPayment || $order->expires_at->isPast()
                || ! $this->verification->matches($order, $current, $verified)) {
                $this->settlement->markReview($current);
                $this->payments->completeEvent($eventId, 'review');

                return;
            }
            $buyer = $this->users->findUserById($order->buyer_user_id);
            if ($buyer === null) {
                $this->settlement->markReview($current);
                $this->payments->completeEvent($eventId, 'review');

                return;
            }
            foreach ($order->items as $item) {
                $this->consume->commitReservedStockForPaidOrder($buyer, $order->store_id, 'order:'.$order->id.':'.$item->variant_id);
            }
            $wallet = $this->wallets->provisionWallet($order->store_id, $order->currency);
            $accounts = $wallet->accounts->keyBy(fn ($account) => $account->type->value);
            $clearing = $accounts[LedgerAccountType::ProviderClearing->value]->id;
            $locked = $accounts[LedgerAccountType::StoreLocked->value]->id;
            $money = fn (int $amount) => Money::fromMinorUnits($amount, $order->currency);
            $net = $order->total_minor - $order->commission_minor;
            $lines = [new LedgerPostingLine($clearing, LedgerEntrySide::Debit, $money($order->total_minor))];
            if ($net > 0) {
                $lines[] = new LedgerPostingLine($locked, LedgerEntrySide::Credit, $money($net));
            }
            if ($order->commission_minor > 0) {
                $commission = $this->wallets->platformAccount(LedgerAccountType::PlatformCommission, $order->currency);
                $lines[] = new LedgerPostingLine($commission->id, LedgerEntrySide::Credit, $money($order->commission_minor));
            }
            $transaction = $this->post->postLedgerTransaction('payment:'.$current->id, 'payment:'.$current->id, $lines);
            if ($current->collection_model === PaymentCollectionModel::PlatformEscrow) {
                $this->settlement->recordEscrow($order->id, $current->id, $transaction->id, $net, $order->currency, false);
                $this->settlement->markVerified($current, $verified->providerPaymentReference);
                $this->orders->transition($order, OrderStatus::Paid, null);
                $this->payments->completeEvent($eventId, 'processed');

                return;
            }
            $fee = $this->verification->merchantFee($order, $verified);
            if ($fee !== null && $fee > 0) {
                $fees = $accounts[LedgerAccountType::StoreProcessingFees->value]->id;
                $this->post->postLedgerTransaction('payment-fee:'.$current->id, 'payment-fee:'.$current->id, [
                    new LedgerPostingLine($locked, LedgerEntrySide::Debit, $money($fee)),
                    new LedgerPostingLine($fees, LedgerEntrySide::Credit, $money($fee)),
                ]);
            }
            $this->settlement->recordEscrow($order->id, $current->id, $transaction->id, $net - ($fee ?? 0), $order->currency, $fee !== null);
            $this->settlement->markVerified($current, $verified->providerPaymentReference);
            $this->orders->transition($order, OrderStatus::Paid, null);
            $this->payments->completeEvent($eventId, 'processed');
        });
    }
}
