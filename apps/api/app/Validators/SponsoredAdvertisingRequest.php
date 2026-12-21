<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\AdvertisingPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SponsoredAdvertisingRequest extends FormRequest
{
    public function rules(): array
    {
        return ['placement' => ['required', Rule::enum(AdvertisingPlacement::class)],
            'q' => ['required_if:placement,search', 'nullable', 'string', 'min:2', 'max:100'],
            'productId' => ['required_if:placement,product_page', 'nullable', 'uuid']];
    }
}
