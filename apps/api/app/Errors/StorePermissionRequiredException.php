<?php

declare(strict_types=1);

namespace App\Errors;

use App\Enums\StorePermission;
use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

final class StorePermissionRequiredException extends KobbiApplicationException
{
    public function __construct(private readonly StorePermission $permission)
    {
        parent::__construct('The required store permission is missing.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PermissionDenied;
    }

    public function httpStatusCode(): int
    {
        return Response::HTTP_FORBIDDEN;
    }

    public function errorDetails(): array
    {
        return ['permission' => $this->permission->value];
    }
}
