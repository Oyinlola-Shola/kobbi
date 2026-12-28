<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PaymentCollectionModel;
use App\Interfaces\EscrowTransferRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentEscrowTransferRepository implements EscrowTransferRepositoryInterface
{
    public function isPlatformEscrow(string $paymentId): bool
    {
        return DB::table('marketplace_payments')->where('id', $paymentId)
            ->where('collection_model', PaymentCollectionModel::PlatformEscrow->value)->exists();
    }

    public function transfer(string $escrowId): ?object
    {
        return DB::table('escrow_transfers')->where('escrow_id', $escrowId)->lockForUpdate()->first();
    }

    public function create(string $escrowId): object
    {
        $id = (string) Str::uuid();
        DB::table('escrow_transfers')->insert(['id' => $id, 'escrow_id' => $escrowId,
            'reference' => 'KOBBI-ESCROW-'.$id, 'status' => 'ready', 'created_at' => now(), 'updated_at' => now()]);

        return $this->transfer($escrowId);
    }

    public function update(string $id, string $status, ?string $providerReference = null): void
    {
        $values = ['status' => $status, 'updated_at' => now()];
        if ($providerReference !== null) {
            $values['provider_reference'] = $providerReference;
        }
        DB::table('escrow_transfers')->where('id', $id)->update($values);
    }
}
