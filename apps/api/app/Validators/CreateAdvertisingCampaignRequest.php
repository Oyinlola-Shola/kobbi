<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\AdvertisingObjective;
use App\Enums\AdvertisingPlacement;
use Illuminate\Validation\Rule;

final class CreateAdvertisingCampaignRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'productId' => ['nullable', 'uuid'],
            'objective' => ['required', Rule::enum(AdvertisingObjective::class)],
            'placements' => ['required', 'array', 'min:1'], 'placements.*' => ['required', 'distinct', Rule::enum(AdvertisingPlacement::class)],
            'budget' => ['required', 'array:amountMinor,currency'], 'budget.amountMinor' => ['required', 'integer', 'min:1'],
            'budget.currency' => ['required', Rule::in(['NGN'])], 'startsAt' => ['required', 'date'],
            'endsAt' => ['required', 'date', 'after:startsAt'], 'status' => ['prohibited']];
    }
}
