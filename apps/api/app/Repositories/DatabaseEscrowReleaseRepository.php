<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\Payments\LedgerLine;
use App\Enums\EscrowStatus;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Enums\OrderDisputeStatus;
use App\Errors\EscrowNotEligibleException;
use App\Interfaces\EscrowReleaseRepositoryInterface;
use App\Interfaces\RiskHoldRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseEscrowReleaseRepository implements EscrowReleaseRepositoryInterface
{
    public function __construct(private PostLedgerTransactionCommand $ledger, private RiskHoldRepositoryInterface $risk)
    {
    }

    public function getEscrowReleaseCandidates(?string $afterId): array
    {
        return DB::table('escrow_records')->join('order_receipts', 'order_receipts.order_id', '=', 'escrow_records.order_id')
            ->where('escrow_records.status', EscrowStatus::Held->value)->whereNotNull('escrow_records.fee_recorded_at')
            ->when($afterId !== null, fn ($query) => $query->where('escrow_records.id', '>', $afterId))
            ->orderBy('escrow_records.id')->limit(100)->get(['escrow_records.id', 'escrow_records.store_id', 'escrow_records.order_id'])->all();
    }

    public function releaseEscrowFundsAfterBuyerConfirmsReceipt(string $storeId, string $orderId, int $minimumHoldHours): array
    {
        return DB::transaction(function () use ($storeId, $orderId, $minimumHoldHours): array {
            DB::table('orders')->where('store_id', $storeId)->where('id', $orderId)->lockForUpdate()->firstOrFail();
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $escrow = DB::table('escrow_records')->where('store_id', $storeId)->where('order_id', $orderId)->lockForUpdate()->firstOrFail();
            if ($escrow->status === EscrowStatus::Released->value) {
                return ['id' => $escrow->id, 'status' => $escrow->status];
            }
            $delivery = DB::table('deliveries')->where('store_id', $storeId)->where('order_id', $orderId)->first();
            $receipt = DB::table('order_receipts')->where('store_id', $storeId)->where('order_id', $orderId)->first();
            $dispute = DB::table('order_disputes')->where('order_id', $orderId)->where('status', OrderDisputeStatus::Open->value)->exists();
            if ($escrow->status !== EscrowStatus::Held->value || $escrow->fee_recorded_at === null
                || $escrow->processing_fee_minor === null || $delivery?->delivered_at === null || $receipt === null
                || $dispute || $this->risk->hasActiveRiskHold($storeId, $orderId) || now()->lt(\Illuminate\Support\Carbon::parse($delivery->delivered_at)->addHours($minimumHoldHours))) {
                throw new EscrowNotEligibleException;
            }
            $net = (int) $escrow->gross_minor - (int) $escrow->commission_minor - (int) $escrow->processing_fee_minor;
            if ($net <= 0) {
                throw new EscrowNotEligibleException;
            }
            $amount = Money::fromMinorUnits($net, $escrow->currency);
            $this->ledger->postLedgerTransaction($storeId, 'escrow-release-'.$escrow->id, 'escrow-release-'.$escrow->id,
                LedgerTransactionType::EscrowReleased, [
                    new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Debit, $amount),
                    new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Credit, $amount),
                ]);
            DB::table('escrow_records')->where('id', $escrow->id)->update(['status' => EscrowStatus::Released->value, 'released_at' => now()]);

            return ['id' => $escrow->id, 'status' => EscrowStatus::Released->value];
        });
    }
}
