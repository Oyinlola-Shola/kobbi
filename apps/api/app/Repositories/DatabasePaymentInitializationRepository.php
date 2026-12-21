<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Enums\OrderStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\StoreAccountProvisioningStatus;
use App\Errors\PaymentUnavailableException;
use App\Interfaces\PaymentInitializationRepositoryInterface;
use App\Types\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabasePaymentInitializationRepository implements PaymentInitializationRepositoryInterface
{
    public function getPayableOrder(string $userId, string $orderId): object
    {
        $order = DB::table('orders')->join('users', 'users.id', '=', 'orders.buyer_user_id')
            ->join('store_connected_accounts', 'store_connected_accounts.store_id', '=', 'orders.store_id')
            ->where('orders.id', $orderId)->where('orders.buyer_user_id', $userId)
            ->first(['orders.*', 'users.email', 'users.name', 'store_connected_accounts.provider_account_reference',
                'store_connected_accounts.provisioning_status']);

        if ($order === null) {
            abort(404);
        }
        if ($order->status !== OrderStatus::PendingPayment->value || $order->total_minor <= 0
            || $order->provisioning_status !== StoreAccountProvisioningStatus::Provisioned->value
            || ! is_string($order->provider_account_reference) || $order->provider_account_reference === '') {
            throw new PaymentUnavailableException;
        }

        return $order;
    }

    public function claimPayment(string $userId, string $orderId, int $commissionBasisPoints): object
    {
        return DB::transaction(function () use ($userId, $orderId, $commissionBasisPoints): object {
            DB::table('orders')->where('id', $orderId)->where('buyer_user_id', $userId)->lockForUpdate()->firstOrFail();
            $order = $this->getPayableOrder($userId, $orderId);
            $payment = DB::table('payment_transactions')->where('order_id', $orderId)->first();
            if ($payment !== null) {
                if ($payment->status !== PaymentTransactionStatus::Pending->value) {
                    throw new PaymentUnavailableException;
                }

                return $payment;
            }

            $id = (string) Str::uuid();
            $commission = Money::fromMinorUnits((int) $order->total_minor, $order->currency)
                ->calculatePercentageInBasisPoints($commissionBasisPoints);
            DB::table('payment_transactions')->insert([
                'id' => $id, 'order_id' => $orderId, 'store_id' => $order->store_id, 'provider_reference' => $id,
                'status' => PaymentTransactionStatus::Pending->value, 'amount_minor' => $order->total_minor,
                'currency' => $order->currency, 'commission_minor' => $commission->amountInMinorUnits,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return DB::table('payment_transactions')->where('id', $id)->firstOrFail();
        });
    }

    public function getPaymentCheckout(string $userId, string $paymentId): array
    {
        $payment = DB::table('payment_transactions')->join('orders', 'orders.id', '=', 'payment_transactions.order_id')
            ->whereColumn('orders.store_id', 'payment_transactions.store_id')->where('orders.buyer_user_id', $userId)
            ->where('payment_transactions.id', $paymentId)->firstOrFail(['payment_transactions.*']);
        if ($payment->checkout_reference === null || ($payment->checkout_expires_at !== null && now()->gte($payment->checkout_expires_at))) {
            throw new PaymentUnavailableException;
        }

        return ['id' => $payment->id, 'orderId' => $payment->order_id, 'status' => $payment->status,
            'redirectUrl' => $payment->redirect_url, 'expiresAt' => $payment->checkout_expires_at,
            'amount' => ['amountMinor' => (int) $payment->amount_minor, 'currency' => $payment->currency]];
    }

    public function recordCheckout(string $paymentId, PaymentInitializationResult $result): void
    {
        DB::table('payment_transactions')->where('id', $paymentId)
            ->where('status', PaymentTransactionStatus::Pending->value)->whereNull('checkout_reference')
            ->update(['checkout_reference' => $result->providerCheckoutReference, 'redirect_url' => $result->paymentRedirectUrl,
                'checkout_expires_at' => $result->expiresAt, 'updated_at' => now()]);
    }
}
