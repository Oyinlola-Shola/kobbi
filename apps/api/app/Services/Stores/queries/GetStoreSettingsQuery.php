<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Models\User;

final class GetStoreSettingsQuery
{
    public function getStoreSettings(User $user): array
    {
        return [
            'currency' => 'USD',
            'timezone' => 'UTC',
            'return_policy' => '',
        ];
    }
}
