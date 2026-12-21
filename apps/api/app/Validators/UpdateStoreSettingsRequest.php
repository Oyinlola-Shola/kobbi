<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
use App\Constants\StoreSettingsLimits;

final class UpdateStoreSettingsRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.UserAccountLimits::MAXIMUM_NAME_LENGTH],
            'description' => ['sometimes', 'nullable', 'string', 'max:'.StoreSettingsLimits::MAXIMUM_DESCRIPTION_LENGTH],
            'supportEmail' => ['sometimes', 'nullable', 'email:rfc', 'max:254'],
            'timezone' => ['sometimes', 'required', 'timezone'],
            'ownerUserId' => ['prohibited'],
            'owner_user_id' => ['prohibited'],
            'publicationStatus' => ['prohibited'],
            'publication_status' => ['prohibited'],
            'role' => ['prohibited'],
            'permissions' => ['prohibited'],
        ];
    }
}
