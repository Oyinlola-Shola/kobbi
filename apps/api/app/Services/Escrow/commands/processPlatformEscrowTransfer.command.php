<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Configs\PaymentConfiguration;
use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Errors\PaymentProviderFundsNotYetSettledException;
use App\Interfaces\EscrowTransferRepositoryInterface;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRiskHoldRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use App\Interfaces\PlatformEscrowBalanceRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Throwable;

final readonly class ProcessPlatformEscrowTransferCommand
{
    public function __construct(private OrderFulfilmentRepositoryInterface $fulfilment,
        private PaymentSettlementRepositoryInterface $orders, private EscrowTransferRepositoryInterface $transfers,
        private StoreConnectedAccountRepositoryInterface $accounts, private FundsTransferProviderInterface $provider,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post,
        private PaymentConfiguration $configuration, private OrderRiskHoldRepositoryInterface $holds,
        private PlatformRestrictionRepositoryInterface $restrictions, private PlatformEscrowBalanceRepositoryInterface $balances) {}

    public function processPlatformEscrowTransfer(string $orderId): bool
    {
        $data = $this->fulfilment->transaction(function () use ($orderId): ?array {
            $order = $this->orders->lockOrder($orderId);
            $escrow = $this->fulfilment->lockEscrow($orderId);
            $transfer = $escrow === null ? null : $this->transfers->transfer($escrow->id);
            $account = $this->accounts->findForStore($order->store_id)?->provider_account_reference;
            $platform = $this->configuration->getBachsPlatformAccountReference();
            if ($escrow === null || $escrow->status !== 'held' || $transfer === null || ! is_string($account)
                || $platform === null || ! in_array($transfer->status, ['ready', 'submitted'], true)) {
                return null;
            }
            $send = $transfer->status === 'ready';
            if ($send && (! $this->balances->isRecentlyFunded($order->currency) || $order->status !== OrderStatus::ReceiptConfirmed || $this->orders->hasProviderDispute($escrow->payment_id)
                || $this->holds->active($orderId) || $this->restrictions->isStoreRestricted($order->store_id)
                || $this->restrictions->isUserRestricted($order->buyer_user_id))) {
                return null;
            }
            if ($send) {
                $this->transfers->update($transfer->id, 'submitted');
            }

            return [$transfer, $account, $platform, Money::fromMinorUnits((int) $escrow->locked_minor, $order->currency), $send];
        });
        if ($data === null) {
            return false;
        }
        [$transfer, $account, $platform, $amount, $send] = $data;
        if ($send) {
            try {
                $this->provider->sendFundsFromPlatformToStore(new StoreFundsTransferData(
                    $transfer->reference, $account, $amount, $orderId, 'Order escrow release',
                ));
            } catch (PaymentProviderFundsNotYetSettledException) {
                $this->fulfilment->transaction(function () use ($transfer): void {
                    $current = $this->transfers->transfer($transfer->escrow_id);
                    if ($current?->status === 'submitted') {
                        $this->transfers->update($current->id, 'ready');
                    }
                });

                return false;
            } catch (Throwable) {
                return false;
            }
        }
        try {
            $verified = $this->provider->findTransferForAccount($account, $transfer->reference);
        } catch (Throwable) {
            return false;
        }
        if ($verified === null || $verified->status !== 'paid') {
            return false;
        }

        return $this->fulfilment->transaction(function () use ($orderId, $transfer, $account, $platform, $amount, $verified): bool {
            $order = $this->orders->lockOrder($orderId);
            $escrow = $this->fulfilment->lockEscrow($orderId);
            $current = $this->transfers->transfer($transfer->escrow_id);
            if ($escrow === null || $escrow->status !== 'held' || $current?->status !== 'submitted') {
                return false;
            }
            if ($verified->source !== $platform || $verified->destination !== $account
                || $verified->reference !== $transfer->reference || ! $verified->amount->equals($amount)) {
                $this->transfers->update($current->id, 'review', $verified->id);

                return false;
            }
            $accounts = $this->wallets->provisionWallet($order->store_id, $order->currency)->accounts
                ->keyBy(fn ($entry) => $entry->type->value);
            $transaction = $this->post->postLedgerTransaction('escrow-release:'.$orderId, 'escrow-release:'.$orderId, [
                new LedgerPostingLine($accounts[LedgerAccountType::StoreLocked->value]->id, LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Credit, $amount),
            ]);
            $this->transfers->update($current->id, 'paid', $verified->id);
            $this->fulfilment->releaseEscrow($escrow->id, $transaction->id);

            return true;
        });
    }
}
