<?php

declare(strict_types=1);

namespace App\Validators;

final class ReplaceProductCategoriesRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['categoryIds' => ['present', 'array', 'list'], 'categoryIds.*' => ['required', 'uuid', 'distinct']];
    }
}
