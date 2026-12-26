<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\StoreWithdrawal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreWithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $withdrawal = $this->resource;
        assert($withdrawal instanceof StoreWithdrawal);

        return ['id' => $withdrawal->id, 'storeId' => $withdrawal->store_id, 'status' => $withdrawal->status->value,
            'amount' => ['amountMinor' => $withdrawal->amount_minor, 'currency' => $withdrawal->currency],
            'reservedMinor' => $withdrawal->reserved_minor, 'feeMinor' => $withdrawal->fee_minor, 'createdAt' => $withdrawal->created_at];
    }
}
