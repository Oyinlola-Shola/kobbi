<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\StoreColorTheme;
use App\Enums\StoreThemeTemplate;
use Illuminate\Validation\Rule;

final class StoreAppearanceRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'themeTemplate' => ['required', 'string', Rule::enum(StoreThemeTemplate::class)],
            'colorTheme' => ['required', 'string', Rule::enum(StoreColorTheme::class)],
        ];
    }
}
