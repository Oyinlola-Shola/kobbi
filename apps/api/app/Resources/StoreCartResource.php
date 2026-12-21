<?php

declare(strict_types=1);

namespace App\Resources;

use App\Types\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreCartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'store' => (new PublicStoreProfileResource($this->resource['store']))->resolve($request),
            'lines' => collect($this->resource['lines'])->map(fn (array $line): array => [
                'product' => (new PublicProductSummaryResource($line['product']))->resolve($request),
                'quantity' => $line['quantity'], 'lineTotal' => $this->money($line['lineTotal']),
            ])->all(),
            'itemCount' => $this->resource['itemCount'],
            'subtotal' => $this->money($this->resource['subtotal']),
        ];
    }

    private function money(Money $money): array
    {
        return ['amountMinor' => $money->amountInMinorUnits, 'currency' => $money->currencyCode];
    }
}
