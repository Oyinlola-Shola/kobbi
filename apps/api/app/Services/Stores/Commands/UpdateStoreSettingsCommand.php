<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Models\User;

final class UpdateStoreSettingsCommand
{
    public function updateStoreSettings(User $user, array $data): void
    {
        // Persist settings; placeholder implementation.
    }
}
