<?php

declare(strict_types=1);

namespace App\Validators;

final class SellerOnboardingRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'country' => ['required', 'string', 'regex:/^[A-Z]{2}$/'],
            'storeId' => ['prohibited'],
            'ownerUserId' => ['prohibited'],
            'connectedAccountId' => ['prohibited'],
            'verificationStatus' => ['prohibited'],
            'canSell' => ['prohibited'],
            'returnUrl' => ['prohibited'],
            'refreshUrl' => ['prohibited'],
        ];
    }
}
