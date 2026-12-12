<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;

interface AuthenticationDeviceRepositoryInterface
{
    public function listTokens(User $user): array;

    public function revokeToken(User $user, int $tokenId): bool;
}
