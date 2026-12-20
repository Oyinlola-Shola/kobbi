<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Enums\PlatformPermission;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class GrantPlatformPermissionCommand
{
    public function __construct(private PlatformAccessRepositoryInterface $platformAccessRepository)
    {
    }

    public function grantPlatformPermission(User $actor, string $targetUserId, PlatformPermission $permission, string $reason): void
    {
        if (mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH) {
            throw ValidationException::withMessages(['reason' => ValidationErrorMessage::PROVIDE_A_REASON_FOR_THE_PERMISSION_GRANT]);
        }
        $this->platformAccessRepository->grantPermission($actor, $targetUserId, $permission, $reason);
    }
}
