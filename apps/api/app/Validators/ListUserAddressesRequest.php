<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
use App\Constants\PaginationLimits;
use App\Constants\UserAccountValidation;
use Closure;
use Illuminate\Support\Facades\Validator;

final class ListUserAddressesRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'perPage' => ['sometimes', 'integer', 'between:'.PaginationLimits::MINIMUM_PER_PAGE.','.PaginationLimits::MAXIMUM_PER_PAGE],
            'cursor' => ['sometimes', 'bail', 'string', 'max:'.UserAccountLimits::MAXIMUM_CURSOR_LENGTH, function (string $attribute, string $value, Closure $fail): void {
                $decoded = base64_decode(str_replace(['-', '_'], ['+', '/'], $value), true);
                $parameters = $decoded === false ? null : json_decode($decoded, true);

                if (! is_array($parameters) || ! is_bool($parameters['_pointsToNextItems'] ?? null)
                    || Validator::make($parameters, [
                        'id' => ['required', 'uuid'],
                        'created_at' => ['required', 'date', 'date_format:'.UserAccountValidation::CURSOR_TIMESTAMP_FORMAT],
                    ])->fails()) {
                    $fail(UserAccountValidation::INVALID_ADDRESS_CURSOR);
                }
            }],
            ...$this->protectedAccountFields(),
        ];
    }
}
