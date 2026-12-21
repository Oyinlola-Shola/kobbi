<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderDisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\ReceiptConfirmationSource;
use App\Interfaces\RiskHoldRepositoryInterface;
use App\Errors\OrderReceiptUnavailableException;
use App\Interfaces\OrderReceiptRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseOrderReceiptRepository implements OrderReceiptRepositoryInterface
{
    public function __construct(private RiskHoldRepositoryInterface $risk) {}

    public function automaticallyConfirmOrderReceipts(int $daysAfterDelivery): int
    {
        $cutoff = now()->subDays(max(1, $daysAfterDelivery));
        $ids = DB::table('orders')->join('deliveries', 'deliveries.order_id', '=', 'orders.id')
            ->whereColumn('deliveries.store_id', 'orders.store_id')->where('orders.status', OrderStatus::Paid->value)
            ->whereNotNull('deliveries.delivered_at')->where('deliveries.delivered_at', '<=', $cutoff)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('order_receipts')->whereColumn('order_receipts.order_id', 'orders.id'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('order_disputes')
                ->whereColumn('order_disputes.order_id', 'orders.id')->where('order_disputes.status', OrderDisputeStatus::Open->value))
            ->orderBy('deliveries.delivered_at')->limit(100)->pluck('orders.id');
        $confirmed = 0;
        foreach ($ids as $id) {
            $confirmed += (int) DB::transaction(function () use ($id, $cutoff): bool {
                $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
                if ($order === null || $order->status !== OrderStatus::Paid->value) {
                    return false;
                }
                DB::table('stores')->where('id', $order->store_id)->lockForUpdate()->firstOrFail();
                $delivery = DB::table('deliveries')->where('order_id', $id)->where('store_id', $order->store_id)->first();
                if ($delivery?->delivered_at === null || $delivery->delivered_at > $cutoff->toDateTimeString()
                    || DB::table('order_receipts')->where('order_id', $id)->exists()
                    || DB::table('order_disputes')->where('order_id', $id)->where('status', OrderDisputeStatus::Open->value)->exists()
                    || $this->risk->hasActiveRiskHold($order->store_id, $id)) {
                    return false;
                }
                DB::table('order_receipts')->insert(['id' => (string) Str::uuid(), 'order_id' => $id,
                    'store_id' => $order->store_id, 'buyer_user_id' => $order->buyer_user_id,
                    'source' => ReceiptConfirmationSource::Automatic->value, 'confirmed_at' => now()]);

                return true;
            });
        }

        return $confirmed;
    }

    public function confirmOrderReceipt(string $userId, string $orderId): array
    {
        return DB::transaction(function () use ($userId, $orderId): array {
            $order = DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->lockForUpdate()->firstOrFail();
            $existing = $this->getOrderReceipt($userId, $orderId);
            if ($existing['receipt'] !== null) {
                return $existing;
            }
            if (DB::table('order_disputes')->where('order_id', $orderId)->where('status', OrderDisputeStatus::Open->value)->exists()) {
                throw new OrderReceiptUnavailableException;
            }
            if ($order->status !== OrderStatus::Paid->value || ! DB::table('deliveries')
                ->where('order_id', $orderId)->where('store_id', $order->store_id)->exists()) {
                throw new OrderReceiptUnavailableException;
            }
            DB::table('order_receipts')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId,
                'store_id' => $order->store_id, 'buyer_user_id' => $userId, 'source' => ReceiptConfirmationSource::Buyer->value, 'confirmed_at' => now()]);

            return $this->getOrderReceipt($userId, $orderId);
        });
    }

    public function getOrderReceipt(string $userId, string $orderId): array
    {
        DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->firstOrFail();
        $receipt = DB::table('order_receipts')->where('order_id', $orderId)->where('buyer_user_id', $userId)->first();

        return ['receipt' => $receipt === null ? null : ['id' => $receipt->id, 'orderId' => $receipt->order_id,
            'source' => $receipt->source, 'confirmedAt' => $receipt->confirmed_at]];
    }
}
