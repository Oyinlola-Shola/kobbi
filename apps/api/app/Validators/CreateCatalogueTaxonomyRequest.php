<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Constants\CatalogueLimits;

use Illuminate\Validation\Rule;

final class CreateCatalogueTaxonomyRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['category', 'brand', 'attribute'])],
            'name' => ['required', 'string', 'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'parentId' => ['sometimes', 'nullable', 'uuid'],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }
}
