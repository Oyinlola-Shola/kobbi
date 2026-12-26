<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreLedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $entry = $this->resource;
        assert($entry instanceof LedgerEntry);

        return ['id' => $entry->id, 'reference' => $entry->transaction->reference,
            'accountType' => $entry->account->type->value, 'side' => $entry->side->value,
            'amount' => ['amountMinor' => $entry->amount_minor, 'currency' => $entry->currency],
            'postedAt' => $entry->transaction->posted_at];
    }
}
