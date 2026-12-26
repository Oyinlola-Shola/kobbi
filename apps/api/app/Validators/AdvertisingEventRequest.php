<?php

declare(strict_types=1);

namespace App\Validators;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdvertisingEventRequest extends FormRequest
{
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'max:2048'], 'type' => ['required', Rule::in(['impression', 'click'])]];
    }
}
