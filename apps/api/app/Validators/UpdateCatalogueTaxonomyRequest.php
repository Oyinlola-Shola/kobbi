<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Constants\CatalogueLimits;

final class UpdateCatalogueTaxonomyRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'isActive' => ['sometimes', 'boolean'],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }
}
