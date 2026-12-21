<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PaymentTransactionStatus;
use App\Interfaces\PaymentTransactionRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class DatabasePaymentTransactionRepository implements PaymentTransactionRepositoryInterface
{
    public function getBuyerPaymentStatus(string $userId, string $paymentId): array
    {
        $payment = DB::table('payment_transactions')->join('orders', 'orders.id', '=', 'payment_transactions.order_id')
            ->whereColumn('orders.store_id', 'payment_transactions.store_id')
            ->where('orders.buyer_user_id', $userId)->where('payment_transactions.id', $paymentId)
            ->firstOrFail(['payment_transactions.id', 'payment_transactions.order_id', 'payment_transactions.status',
                'payment_transactions.amount_minor', 'payment_transactions.currency']);

        return ['id' => $payment->id, 'orderId' => $payment->order_id, 'status' => PaymentTransactionStatus::from($payment->status)->value,
            'amount' => ['amountMinor' => (int) $payment->amount_minor, 'currency' => $payment->currency]];
    }
}
