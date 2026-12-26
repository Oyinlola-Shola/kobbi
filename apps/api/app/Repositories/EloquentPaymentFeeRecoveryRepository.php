<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\FeeRecoveryStatus;
use App\Interfaces\PaymentFeeRecoveryRepositoryInterface;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentPaymentFeeRecoveryRepository implements PaymentFeeRecoveryRepositoryInterface
{
    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function candidates(int $limit): array
    {
        return DB::table('order_escrows')->where('status', 'held')->whereNull('fee_settled_at')
            ->orderBy('updated_at')->limit($limit)->get(['payment_id', 'order_id'])->all();
    }

    public function lockEscrow(string $paymentId): ?object
    {
        return DB::table('order_escrows')->where('payment_id', $paymentId)->lockForUpdate()->first();
    }

    public function recovery(string $paymentId): ?object
    {
        return DB::table('payment_fee_recoveries')->where('payment_id', $paymentId)->lockForUpdate()->first();
    }

    public function createRecovery(string $paymentId, string $reference, int $amount, string $currency, string $transactionId): object
    {
        DB::table('payment_fee_recoveries')->insert(['id' => (string) Str::uuid(), 'payment_id' => $paymentId,
            'reference' => $reference, 'amount_minor' => $amount, 'currency' => $currency, 'status' => FeeRecoveryStatus::Ready->value,
            'advance_transaction_id' => $transactionId, 'created_at' => now(), 'updated_at' => now()]);

        return $this->recovery($paymentId);
    }

    public function updateRecovery(string $id, FeeRecoveryStatus $status, ?string $providerId = null, ?string $transactionId = null): void
    {
        $values = ['status' => $status->value, 'updated_at' => now()];
        if ($providerId !== null) {
            $values['provider_reference'] = $providerId;
        }
        if ($transactionId !== null) {
            $values['recovery_transaction_id'] = $transactionId;
        }
        DB::table('payment_fee_recoveries')->where('id', $id)->update($values);
    }

    public function settleEscrow(string $id, int $remaining): void
    {
        DB::table('order_escrows')->where('id', $id)->update(['locked_minor' => $remaining, 'fee_settled_at' => now(), 'updated_at' => now()]);
    }
}
