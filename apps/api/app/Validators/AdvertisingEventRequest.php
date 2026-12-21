<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\AdvertisingEventType;
use App\Enums\AdvertisingPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdvertisingEventRequest extends FormRequest
{
    public function rules(): array
    {
        return ['campaignId' => ['required', 'uuid'], 'eventId' => ['required', 'uuid'],
            'type' => ['required', Rule::enum(AdvertisingEventType::class)],
            'placement' => ['required', Rule::enum(AdvertisingPlacement::class)],
            'servingToken' => ['required_if:type,impression', 'prohibited_if:type,click', 'nullable', 'string', 'max:4096'],
            'impressionId' => ['required_if:type,click', 'prohibited_if:type,impression', 'nullable', 'uuid']];
    }
}
