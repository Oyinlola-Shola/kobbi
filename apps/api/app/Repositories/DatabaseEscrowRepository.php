<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\Payments\LedgerLine;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\EscrowStatus;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProcessingFeePayer;
use App\Enums\UserNotificationType;
use App\Errors\VerifiedPaymentMismatchException;
use App\Interfaces\EscrowRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Services\Notifications\Commands\CreateUserNotificationCommand;
use App\Services\StockMovements\Commands\ConsumeOrderStockReservationsCommand;
use App\Types\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class DatabaseEscrowRepository implements EscrowRepositoryInterface
{
    public function __construct(private PostLedgerTransactionCommand $ledger, private ConsumeOrderStockReservationsCommand $stock, private CreateUserNotificationCommand $notifications)
    {
    }

    public function getPendingFeeRecoveries(?string $afterId): array
    {
        return DB::table('escrow_records')->join('payment_transactions', 'payment_transactions.id', '=', 'escrow_records.payment_id')
            ->join('store_connected_accounts', 'store_connected_accounts.store_id', '=', 'escrow_records.store_id')
            ->where('escrow_records.status', EscrowStatus::Held->value)->whereNull('escrow_records.fee_recorded_at')
            ->whereNotNull('payment_transactions.verified_charge_reference')
            ->when($afterId !== null, fn ($query) => $query->where('escrow_records.id', '>', $afterId))->orderBy('escrow_records.id')
            ->limit(100)->get(['escrow_records.id', 'escrow_records.store_id', 'escrow_records.payment_id',
                'payment_transactions.verified_charge_reference', 'store_connected_accounts.provider_account_reference'])->all();
    }

    public function claimEscrowFeeRecovery(string $storeId, string $escrowId, Money $fee): ?array
    {
        return DB::transaction(function () use ($storeId, $escrowId, $fee): ?array {
            $escrow = DB::table('escrow_records')->where('store_id', $storeId)->where('id', $escrowId)->lockForUpdate()->firstOrFail();
            if ($escrow->fee_recorded_at !== null || $escrow->status !== EscrowStatus::Held->value) {
                return null;
            }
            $available = Money::fromMinorUnits((int) $escrow->gross_minor - (int) $escrow->commission_minor, $escrow->currency);
            if ($fee->currencyCode !== $available->currencyCode || $fee->isNegative() || $fee->isGreaterThan($available)
                || ($escrow->expected_recovery_fee_minor !== null && (int) $escrow->expected_recovery_fee_minor !== $fee->amountInMinorUnits)) {
                throw new VerifiedPaymentMismatchException;
            }
            $updates = ['expected_recovery_fee_minor' => $fee->amountInMinorUnits];
            if ($fee->amountInMinorUnits === 0) {
                $updates += ['processing_fee_minor' => 0, 'fee_recorded_at' => now()];
            }
            DB::table('escrow_records')->where('id', $escrowId)->update($updates);

            return $fee->amountInMinorUnits === 0 ? null : ['reference' => $escrow->fee_recovery_reference];
        });
    }

    public function recordEscrowFeeRecovery(string $storeId, string $escrowId, Money $fee, string $reference, bool $paid): void
    {
        DB::transaction(function () use ($storeId, $escrowId, $fee, $reference, $paid): void {
            $escrow = DB::table('escrow_records')->where('store_id', $storeId)->where('id', $escrowId)->lockForUpdate()->firstOrFail();
            if ($escrow->fee_recorded_at !== null) {
                return;
            }
            if ($escrow->status !== EscrowStatus::Held->value || $escrow->expected_recovery_fee_minor === null
                || (int) $escrow->expected_recovery_fee_minor !== $fee->amountInMinorUnits || $escrow->currency !== $fee->currencyCode
                || $reference === '' || ($escrow->fee_recovery_reference !== null && $escrow->fee_recovery_reference !== $reference)) {
                throw new VerifiedPaymentMismatchException;
            }
            $updates = ['fee_recovery_reference' => $reference];
            if ($paid) {
                if ($fee->amountInMinorUnits > 0) {
                    $this->ledger->postLedgerTransaction($storeId, 'escrow-fee-'.$escrowId, 'escrow-fee-'.$escrowId,
                        LedgerTransactionType::ProcessingFeeRecorded, [
                            new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Debit, $fee),
                            new LedgerLine(LedgerAccountType::StoreProcessingFees, LedgerEntryDirection::Credit, $fee),
                        ]);
                }
                $updates += ['processing_fee_minor' => $fee->amountInMinorUnits, 'fee_recorded_at' => now()];
            }
            DB::table('escrow_records')->where('id', $escrowId)->update($updates);
        });
    }

    public function holdOrderProceedsInEscrow(string $storeId, string $paymentId, VerifiedPaymentTransaction $verified): array
    {
        return DB::transaction(function () use ($storeId, $paymentId, $verified): array {
            $payment = DB::table('payment_transactions')->where('store_id', $storeId)->where('id', $paymentId)
                ->lockForUpdate()->firstOrFail();
            $order = DB::table('orders')->where('store_id', $storeId)->where('id', $payment->order_id)->lockForUpdate()->firstOrFail();
            $gross = Money::fromMinorUnits((int) $payment->amount_minor, $payment->currency);
            $commission = Money::fromMinorUnits((int) $payment->commission_minor, $payment->currency);
            if ($verified->providerPaymentReference === '' || ! $verified->paymentSucceeded || $verified->kobbiPaymentReference !== $payment->provider_reference
                || $payment->checkout_reference === null || $verified->providerCheckoutReference !== $payment->checkout_reference
                || ! $verified->amountCharged->equals($gross) || ! $verified->amountPaid->equals($gross)
                || ($commission->amountInMinorUnits > 0 && ! $verified->kobbiCommission?->equals($commission))
                || $commission->isNegative() || ! $gross->isGreaterThan($commission)
                || ! $gross->equals(Money::fromMinorUnits((int) $order->total_minor, $order->currency))) {
                throw new VerifiedPaymentMismatchException;
            }
            $existing = DB::table('escrow_records')->where('payment_id', $paymentId)->first();
            if ($existing !== null) {
                if ($payment->verified_charge_reference !== $verified->providerPaymentReference) {
                    throw new VerifiedPaymentMismatchException;
                }
                $this->recordMerchantFee($storeId, $existing, $verified);
                return ['id' => $existing->id, 'status' => $existing->status];
            }
            if (DB::table('payment_transactions')->where('verified_charge_reference', $verified->providerPaymentReference)->exists()
                || $order->status !== OrderStatus::PendingPayment->value || $payment->status !== PaymentTransactionStatus::Pending->value) {
                throw new VerifiedPaymentMismatchException;
            }
            $lines = [
                new LedgerLine(LedgerAccountType::ProviderClearing, LedgerEntryDirection::Debit, $gross),
                new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Credit, $gross->subtract($commission)),
            ];
            if ($commission->amountInMinorUnits > 0) {
                $lines[] = new LedgerLine(LedgerAccountType::PlatformCommission, LedgerEntryDirection::Credit, $commission);
            }
            $transaction = $this->ledger->postLedgerTransaction($storeId, 'payment-'.$paymentId, 'payment-'.$paymentId,
                LedgerTransactionType::BuyerPaymentVerified, $lines);
            $id = (string) Str::uuid();
            DB::table('escrow_records')->insert(['id' => $id, 'order_id' => $order->id, 'store_id' => $storeId,
                'payment_id' => $paymentId, 'ledger_transaction_id' => $transaction, 'gross_minor' => $gross->amountInMinorUnits,
                'commission_minor' => $commission->amountInMinorUnits, 'currency' => $gross->currencyCode,
                'status' => EscrowStatus::Held->value, 'created_at' => now()]);
            $this->stock->consumeOrderStockReservations($storeId, $order->id, $order->buyer_user_id);
            DB::table('payment_transactions')->where('id', $paymentId)->update(['status' => PaymentTransactionStatus::Verified->value,
                'verified_charge_reference' => $verified->providerPaymentReference, 'updated_at' => now()]);
            DB::table('orders')->where('id', $order->id)->where('store_id', $storeId)
                ->update(['status' => OrderStatus::Paid->value, 'updated_at' => now()]);

            $this->notifications->createUserNotification($order->buyer_user_id, UserNotificationType::OrderPaid, ['orderId' => $order->id]);
            $this->recordMerchantFee($storeId, DB::table('escrow_records')->where('id', $id)->firstOrFail(), $verified);

            return ['id' => $id, 'status' => EscrowStatus::Held->value];
        });
    }

    private function recordMerchantFee(string $storeId, object $escrow, VerifiedPaymentTransaction $verified): void
    {
        if ($escrow->expected_recovery_fee_minor !== null && $verified->processingFeePaidBy === ProcessingFeePayer::StoreConnectedAccount) {
            throw new VerifiedPaymentMismatchException;
        }
        if ($escrow->fee_recorded_at !== null || $verified->processingFeePaidBy !== ProcessingFeePayer::StoreConnectedAccount
            || $verified->providerProcessingFee === null) {
            return;
        }
        $fee = $verified->providerProcessingFee;
        $available = Money::fromMinorUnits((int) $escrow->gross_minor - (int) $escrow->commission_minor, $escrow->currency);
        if ($fee->currencyCode !== $available->currencyCode || $fee->isNegative() || $fee->isGreaterThan($available)) {
            throw new VerifiedPaymentMismatchException;
        }
        if ($fee->amountInMinorUnits > 0) {
            $this->ledger->postLedgerTransaction($storeId, 'escrow-fee-'.$escrow->id, 'escrow-fee-'.$escrow->id,
                LedgerTransactionType::ProcessingFeeRecorded, [
                    new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Debit, $fee),
                    new LedgerLine(LedgerAccountType::StoreProcessingFees, LedgerEntryDirection::Credit, $fee),
                ]);
        }
        DB::table('escrow_records')->where('id', $escrow->id)->update([
            'processing_fee_minor' => $fee->amountInMinorUnits, 'fee_recorded_at' => now(),
        ]);
    }
}
