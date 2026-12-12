<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\AuthenticationDeviceRepositoryInterface;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;

final readonly class RevokeDeviceCommand
{
    public function __construct(
        private AuthenticationDeviceRepositoryInterface $devices,
        private AuthenticationSessionRepositoryInterface $sessions,
        private AuthenticatorRepositoryInterface $authenticators,
    ) {}

    public function revokeDevice(User $user, string $type, string $id): void
    {
        $this->authenticators->withUserLock($user, function () use ($user, $type, $id): void {
            $revoked = match ($type) {
                'sessions' => $this->sessions->revoke($user, $id),
                'tokens' => ctype_digit($id) && $this->devices->revokeToken($user, (int) $id),
                default => false,
            };
            abort_unless($revoked, 404);
        });
    }
}
