<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

final class PlatformPermissionRequiredException extends KobbiApplicationException
{
    public function __construct(private readonly string $permission)
    {
        parent::__construct('The required platform permission is missing.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PlatformPermissionRequired;
    }

    public function httpStatusCode(): int
    {
        return Response::HTTP_FORBIDDEN;
    }

    public function errorDetails(): array
    {
        return ['permission' => $this->permission];
    }
}
