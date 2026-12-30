<?php

declare(strict_types=1);

namespace App\Services\Refunds\Commands;

use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Dtos\Payments\PaymentRefundData;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Enums\PaymentCollectionModel;
use App\Enums\RefundWorkflowStatus;
use App\Errors\PaymentProviderFundsNotYetSettledException;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Contracts\Config\Repository;
use Throwable;

final readonly class ProcessOrderRefundCommand
{
    public function __construct(private OrderRefundRepositoryInterface $refunds, private PaymentSettlementRepositoryInterface $payments,
        private OrderRepositoryInterface $orders, private PaymentProviderInterface $provider, private FundsTransferProviderInterface $transfers,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post, private Repository $config) {}

    public function processOrderRefund(string $id): void
    {
        $refund = $this->refunds->transaction(fn () => $this->refunds->lock($id));
        $payment = $this->refunds->transaction(fn () => $this->payments->lockPayment($refund->payment_id));
        $platform = $this->config->get('payments.providers.bachs.platform_account_reference');
        if (! is_string($platform) || $platform === '' || $payment->charge_reference === null) {
            return;
        }
        $status = RefundWorkflowStatus::from($refund->status);
        if (in_array($status, [RefundWorkflowStatus::FundingReady, RefundWorkflowStatus::RefundReady], true)) {
            if ($this->payments->hasProviderDispute($payment->id)) {
                $this->reset($id, $status, RefundWorkflowStatus::Review);

                return;
            }
            $funding = $status === RefundWorkflowStatus::FundingReady;
            $submitted = $funding ? RefundWorkflowStatus::FundingSubmitted : RefundWorkflowStatus::RefundSubmitted;
            $claimed = $this->refunds->transaction(function () use ($id, $status, $submitted): bool {
                $current = $this->refunds->lock($id);
                if ($current->status !== $status->value) {
                    return false;
                }
                $this->refunds->update($id, $submitted);

                return true;
            });
            if (! $claimed) {
                return;
            }
            try {
                if ($funding) {
                    $this->transfers->sendFundsFromPlatformToStore(new StoreFundsTransferData($refund->funding_reference,
                        $payment->account_reference, Money::fromMinorUnits((int) $refund->commission_minor, $refund->currency),
                        $refund->funding_reference, 'Kobbi refund commission funding'));
                } else {
                    $this->provider->refundPayment(new PaymentRefundData('KOBBI-RF-'.$id, $payment->collection_model === PaymentCollectionModel::PlatformEscrow ? null : $payment->account_reference,
                        $payment->charge_reference, Money::fromMinorUnits((int) $refund->amount_minor, $refund->currency),
                        'Marketplace dispute refund'));
                }
            } catch (PaymentProviderFundsNotYetSettledException) {
                if ($funding) {
                    $this->reset($id, $submitted, $status);
                }
            } catch (Throwable) {
            }

            return;
        }
        if ($status === RefundWorkflowStatus::FundingSubmitted) {
            $transfer = $this->transfers->findTransferForAccount($payment->account_reference, $refund->funding_reference);
            if ($transfer === null) {
                return;
            }
            $expected = Money::fromMinorUnits((int) $refund->commission_minor, $refund->currency);
            $valid = $transfer->source === $platform && $transfer->destination === $payment->account_reference
                && $transfer->reference === $refund->funding_reference && $transfer->amount->equals($expected);
            if (! $valid || $transfer->status === 'failed') {
                $this->reset($id, $status, RefundWorkflowStatus::Review);
            } elseif ($transfer->status === 'paid') {
                $this->reset($id, $status, RefundWorkflowStatus::RefundReady);
            }

            return;
        }
        if ($status === RefundWorkflowStatus::RefundSubmitted) {
            $verified = $this->provider->findRefund($payment->collection_model === PaymentCollectionModel::PlatformEscrow ? null : $payment->account_reference, $payment->charge_reference);
            $expected = Money::fromMinorUnits((int) $refund->amount_minor, $refund->currency);
            if ($verified->charge !== $payment->charge_reference || $verified->reference !== 'KOBBI-RF-'.$id
                || $verified->requested === null || ! $verified->requested->equals($expected)) {
                $this->reset($id, $status, RefundWorkflowStatus::Review);

                return;
            }
            if ($verified->status === 'failed') {
                $this->reset($id, $status, RefundWorkflowStatus::Review);

                return;
            }
            if ($verified->status === 'success') {
                if ($verified->refunded === null || ! $verified->refunded->equals($expected) || $verified->fee === null
                    || $verified->fee->amountInMinorUnits !== 0 || $verified->fee->currencyCode !== $refund->currency
                    || $verified->feeBearer !== 'org') {
                    $this->reset($id, $status, RefundWorkflowStatus::Review);

                    return;
                }
                $this->complete($id, $refund->order_id);
            }
        }
    }

    private function reset(string $id, RefundWorkflowStatus $expected, RefundWorkflowStatus $next): void
    {
        $this->refunds->transaction(function () use ($id, $expected, $next): void {
            if ($this->refunds->lock($id)->status === $expected->value) {
                $this->refunds->update($id, $next);
            }
        });
    }

    private function complete(string $id, ?string $orderId): void
    {
        if ($orderId === null) {
            return;
        }
        $this->refunds->transaction(function () use ($id, $orderId): void {
            $order = $this->payments->lockOrder($orderId);
            $refund = $this->refunds->lock($id);
            if ($refund->status !== RefundWorkflowStatus::RefundSubmitted->value || $order->status !== OrderStatus::Disputed) {
                return;
            }
            $payable = $this->wallets->platformAccount(LedgerAccountType::BuyerRefundPayable, $order->currency)->id;
            $accounts = $this->wallets->provisionWallet($order->store_id, $order->currency)->accounts->keyBy(fn ($a) => $a->type->value);
            $amount = Money::fromMinorUnits((int) $refund->amount_minor, $order->currency);
            $transaction = $this->post->postLedgerTransaction('refund-paid:'.$id, 'refund-paid:'.$id, [
                new LedgerPostingLine($payable, LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Credit, $amount),
            ]);
            $this->refunds->complete($refund, $transaction->id);
            $this->orders->transition($order, OrderStatus::Refunded, null);
        });
    }
}
