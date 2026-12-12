<?php

declare(strict_types=1);

namespace App\Services\Authentication\Queries;

use App\Interfaces\AuthenticationDeviceRepositoryInterface;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Models\User;

final readonly class ListDevicesQuery
{
    public function __construct(
        private AuthenticationDeviceRepositoryInterface $devices,
        private AuthenticationSessionRepositoryInterface $sessions,
    ) {}

    public function listDevices(User $user, ?string $currentSessionId): array
    {
        return [
            'sessions' => $this->sessions->listSessions($user, $currentSessionId),
            'tokens' => $this->devices->listTokens($user),
        ];
    }
}
