<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\User;

final readonly class ProvisionInitialSuperadminCommand
{
    public function __construct(private PlatformAccessRepositoryInterface $platformAccessRepository)
    {
    }

    public function provisionInitialSuperadmin(string $email, string $reason): User
    {
        if (mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH) {
            throw \Illuminate\Validation\ValidationException::withMessages(['reason' => ValidationErrorMessage::PROVIDE_AN_OPERATIONAL_PROVISIONING_REASON]);
        }
        return $this->platformAccessRepository->provisionInitialSuperadmin($email, $reason);
    }
}
