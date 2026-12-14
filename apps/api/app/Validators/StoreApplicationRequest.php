<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;

final class StoreApplicationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.UserAccountLimits::MAXIMUM_NAME_LENGTH],
            'ownerUserId' => ['prohibited'],
            'owner_user_id' => ['prohibited'],
            'publicationStatus' => ['prohibited'],
            'publication_status' => ['prohibited'],
            'connectedAccountId' => ['prohibited'],
            'connected_account_id' => ['prohibited'],
            'verificationStatus' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'isVerified' => ['prohibited'],
            'is_verified' => ['prohibited'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'permissions' => ['prohibited'],
            'members' => ['prohibited'],
            'storeId' => ['prohibited'],
            'userId' => ['prohibited'],
        ];
    }
}
