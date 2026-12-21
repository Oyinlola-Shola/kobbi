<?php

declare(strict_types=1);

namespace App\Validators;

use Illuminate\Foundation\Http\FormRequest;

final class DiscoverySearchOptInRequest extends FormRequest
{
    public function rules(): array
    {
        return ['searchOptIn' => ['required', 'boolean']];
    }
}
