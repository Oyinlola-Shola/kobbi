<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Configs\EscrowConfiguration;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\EscrowTransferRepositoryInterface;
use App\Interfaces\OrderRiskHoldRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Support\Carbon;

final readonly class ReleaseEligibleOrderEscrowCommand
{
    public function __construct(private OrderFulfilmentRepositoryInterface $fulfilment, private PaymentSettlementRepositoryInterface $orders,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post, private EscrowConfiguration $configuration, private OrderRiskHoldRepositoryInterface $holds,
        private PlatformRestrictionRepositoryInterface $restrictions, private EscrowTransferRepositoryInterface $transfers,
        private ProcessPlatformEscrowTransferCommand $processTransfer) {}

    public function releaseEligibleOrderEscrow(string $orderId): bool
    {
        $result = $this->fulfilment->transaction(function () use ($orderId): bool|array {
            $order = $this->orders->lockOrder($orderId);
            $escrow = $this->fulfilment->lockEscrow($orderId);
            $delivery = $this->fulfilment->delivery($orderId);
            if ($order->status !== OrderStatus::ReceiptConfirmed || $escrow === null || $escrow->status !== 'held'
                || $this->orders->hasProviderDispute($escrow->payment_id) || $this->holds->active($orderId) || $this->restrictions->isStoreRestricted($order->store_id)
                || $this->restrictions->isUserRestricted($order->buyer_user_id) || $escrow->fee_settled_at === null || $delivery?->delivered_at === null || $this->fulfilment->hasOpenDispute($orderId)
                || Carbon::parse($delivery->delivered_at)->addHours(max(0, $this->configuration->getMinimumHoldHoursAfterDelivery()))->isFuture()) {
                return false;
            }
            if ($this->transfers->isPlatformEscrow($escrow->payment_id) && (int) $escrow->locked_minor > 0) {
                if ($this->transfers->transfer($escrow->id) === null) {
                    $this->transfers->create($escrow->id);
                }

                return ['transfer' => true];
            }
            $transactionId = null;
            if ((int) $escrow->locked_minor > 0) {
                $wallet = $this->wallets->provisionWallet($order->store_id, $order->currency);
                $accounts = $wallet->accounts->keyBy(fn ($account) => $account->type->value);
                $amount = Money::fromMinorUnits((int) $escrow->locked_minor, $order->currency);
                $transactionId = $this->post->postLedgerTransaction('escrow-release:'.$orderId, 'escrow-release:'.$orderId, [
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreLocked->value]->id, LedgerEntrySide::Debit, $amount),
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Credit, $amount),
                ])->id;
            }
            $this->fulfilment->releaseEscrow($escrow->id, $transactionId);

            return true;
        });

        return is_array($result) ? $this->processTransfer->processPlatformEscrowTransfer($orderId) : $result;
    }
}
