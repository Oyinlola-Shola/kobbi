<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\PaginationLimits;

final class AdministrationPageRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['perPage' => ['sometimes', 'integer', 'min:'.PaginationLimits::MINIMUM_PER_PAGE, 'max:'.PaginationLimits::MAXIMUM_PER_PAGE],
            'cursor' => ['sometimes', 'string', 'max:1024']];
    }
}
