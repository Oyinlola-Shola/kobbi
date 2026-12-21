<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\DiscoveryFeedLimits;
use Illuminate\Foundation\Http\FormRequest;

final class DiscoveryFeedRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.DiscoveryFeedLimits::MAXIMUM_PAGE_SIZE],
            'cursor' => ['sometimes', 'string'],
        ];
    }

    public function pageSize(): int
    {
        return (int) ($this->validated('per_page') ?? DiscoveryFeedLimits::DEFAULT_PAGE_SIZE);
    }
}
