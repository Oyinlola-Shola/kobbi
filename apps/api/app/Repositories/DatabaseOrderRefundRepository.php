<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\Payments\LedgerLine;
use App\Dtos\Payments\PaymentRefundResult;
use App\Enums\EscrowStatus;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Enums\OrderDisputeStatus;
use App\Enums\OrderRefundStatus;
use App\Enums\UserNotificationType;
use App\Errors\OrderDisputeUnavailableException;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Interfaces\RiskHoldRepositoryInterface;
use App\Services\Notifications\Commands\CreateUserNotificationCommand;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class DatabaseOrderRefundRepository implements OrderRefundRepositoryInterface
{
    public function __construct(
        private PostLedgerTransactionCommand $ledger,
        private RiskHoldRepositoryInterface $risk,
        private CreateUserNotificationCommand $notifications,
    ) {}

    public function getBuyerOrderRefunds(string $userId, string $orderId): array
    {
        DB::table('orders')->where('id', $orderId)->where('buyer_user_id', $userId)->firstOrFail();

        return $this->refundResponse($orderId);
    }

    public function getStoreOrderRefunds(string $storeId, string $orderId): array
    {
        DB::table('orders')->where('id', $orderId)->where('store_id', $storeId)->firstOrFail();

        return $this->refundResponse($orderId);
    }

    private function refundResponse(string $orderId): array
    {
        return DB::table('order_refunds')->where('order_id', $orderId)->get()->map(static fn (object $refund): array => [
            'id' => $refund->id, 'status' => $refund->status,
            'amount' => ['amountMinor' => (int) $refund->gross_minor, 'currency' => $refund->currency],
            'createdAt' => $refund->created_at,
        ])->all();
    }

    public function requestDisputeRefund(string $disputeId, string $actorId, string $reason): array
    {
        return DB::transaction(function () use ($disputeId, $actorId, $reason): array {
            $reference = DB::table('order_disputes')->where('id', $disputeId)->firstOrFail();
            DB::table('orders')->where('id', $reference->order_id)->lockForUpdate()->firstOrFail();
            DB::table('stores')->where('id', $reference->store_id)->lockForUpdate()->firstOrFail();
            $dispute = DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->firstOrFail();
            $existing = DB::table('order_refunds')->where('dispute_id', $disputeId)->first();
            if ($existing !== null) {
                return ['id' => $existing->id, 'status' => $existing->status];
            }
            $escrow = DB::table('escrow_records')->where('order_id', $dispute->order_id)->where('store_id', $dispute->store_id)
                ->lockForUpdate()->first();
            $account = DB::table('store_connected_accounts')->where('store_id', $dispute->store_id)->first();
            $payment = $escrow === null ? null : DB::table('payment_transactions')->where('id', $escrow->payment_id)->first();
            if ($dispute->status !== OrderDisputeStatus::Open->value || $escrow === null || $escrow->status !== EscrowStatus::Held->value
                || $escrow->fee_recorded_at === null || $escrow->processing_fee_minor === null || ! $account?->provider_account_reference
                || ! $payment?->verified_charge_reference || $this->risk->hasActiveRiskHold($dispute->store_id, $dispute->order_id)) {
                throw new OrderDisputeUnavailableException;
            }
            $gross = (int) $escrow->gross_minor;
            $commission = (int) $escrow->commission_minor;
            $fee = (int) $escrow->processing_fee_minor;
            $net = $gross - $commission - $fee;
            if ($net <= 0 || $commission < 0 || $fee < 0) {
                throw new OrderDisputeUnavailableException;
            }
            $id = (string) Str::uuid();
            $money = fn (int $amount): Money => Money::fromMinorUnits($amount, $escrow->currency);
            $lines = [new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Debit, $money($net)),
                new LedgerLine(LedgerAccountType::BuyerRefundPayable, LedgerEntryDirection::Credit, $money($gross))];
            if ($commission > 0) {
                $lines[] = new LedgerLine(LedgerAccountType::PlatformCommission, LedgerEntryDirection::Debit, $money($commission));
            }
            if ($fee > 0) {
                $lines[] = new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Debit, $money($fee));
            }
            $this->ledger->postLedgerTransaction($dispute->store_id, 'refund-reserve-'.$id, 'refund-reserve-'.$id,
                LedgerTransactionType::RefundRecorded, $lines);
            DB::table('order_refunds')->insert(['id' => $id, 'dispute_id' => $disputeId, 'order_id' => $dispute->order_id,
                'store_id' => $dispute->store_id, 'actor_id' => $actorId, 'provider_account_reference' => $account->provider_account_reference,
                'provider_charge_reference' => $payment->verified_charge_reference, 'gross_minor' => $gross,
                'commission_minor' => $commission, 'processing_fee_minor' => $fee, 'currency' => $escrow->currency,
                'status' => OrderRefundStatus::Pending->value, 'reason' => $reason,
                'commission_returned_at' => $commission === 0 ? now() : null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('escrow_records')->where('id', $escrow->id)->update(['status' => EscrowStatus::Disputed->value]);

            return ['id' => $id, 'status' => OrderRefundStatus::Pending->value];
        });
    }

    public function getPendingOrderRefunds(?string $afterId): array
    {
        return DB::table('order_refunds')->whereIn('status', [OrderRefundStatus::Pending->value, OrderRefundStatus::Processing->value])
            ->when($afterId !== null, fn ($query) => $query->where('id', '>', $afterId))->orderBy('id')->limit(100)->get()->all();
    }

    public function withOrderRefundLock(string $id, callable $operation): void
    {
        DB::transaction(function () use ($id, $operation): void {
            $reference = DB::table('order_refunds')->where('id', $id)->firstOrFail();
            DB::table('orders')->where('id', $reference->order_id)->lockForUpdate()->firstOrFail();
            DB::table('stores')->where('id', $reference->store_id)->lockForUpdate()->firstOrFail();
            $refund = DB::table('order_refunds')->where('id', $id)->lockForUpdate()->firstOrFail();
            if (in_array($refund->status, [OrderRefundStatus::Pending->value, OrderRefundStatus::Processing->value], true)) {
                $operation($refund, $this->risk->hasActiveRiskHold($refund->store_id, $refund->order_id));
            }
        });
    }

    public function recordRefundTransfer(string $id, CompletedFundsTransfer $transfer): void
    {
        $refund = DB::table('order_refunds')->where('id', $id)->lockForUpdate()->firstOrFail();
        if ($refund->provider_transfer_reference !== null && $refund->provider_transfer_reference !== $transfer->providerTransferReference) {
            throw new OrderDisputeUnavailableException;
        }
        $updates = ['provider_transfer_reference' => $transfer->providerTransferReference, 'updated_at' => now()];
        if ($transfer->providerTransferStatus === 'paid') {
            $updates['commission_returned_at'] = now();
        }
        DB::table('order_refunds')->where('id', $id)->update($updates);
    }

    public function recordOrderRefund(string $id, PaymentRefundResult $result): void
    {
        DB::transaction(function () use ($id, $result): void {
            $refund = DB::table('order_refunds')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($refund->status === OrderRefundStatus::Paid->value) {
                return;
            }
            if ($refund->commission_returned_at === null || ($refund->provider_refund_reference !== null
                && $refund->provider_refund_reference !== $result->providerRefundReference)) {
                throw new OrderDisputeUnavailableException;
            }
            $status = match ($result->providerRefundStatus) {
                'success' => OrderRefundStatus::Paid,
                'processing' => OrderRefundStatus::Processing,
                default => OrderRefundStatus::ReviewRequired,
            };
            if ($status === OrderRefundStatus::Paid) {
                $amount = Money::fromMinorUnits((int) $refund->gross_minor, $refund->currency);
                $this->ledger->postLedgerTransaction($refund->store_id, 'refund-paid-'.$id, 'refund-paid-'.$id,
                    LedgerTransactionType::RefundPaid, [
                        new LedgerLine(LedgerAccountType::BuyerRefundPayable, LedgerEntryDirection::Debit, $amount),
                        new LedgerLine(LedgerAccountType::ProviderClearing, LedgerEntryDirection::Credit, $amount),
                    ]);
                DB::table('escrow_records')->where('order_id', $refund->order_id)->update(['status' => EscrowStatus::Refunded->value]);
                DB::table('order_disputes')->where('id', $refund->dispute_id)->update(['status' => OrderDisputeStatus::Resolved->value]);
                $buyer = DB::table('orders')->where('id', $refund->order_id)->value('buyer_user_id');
                $this->notifications->createUserNotification($buyer, UserNotificationType::OrderRefunded, ['orderId' => $refund->order_id]);
            }
            DB::table('order_refunds')->where('id', $id)->update(['provider_refund_reference' => $result->providerRefundReference,
                'status' => $status->value, 'updated_at' => now()]);
        });
    }
}
