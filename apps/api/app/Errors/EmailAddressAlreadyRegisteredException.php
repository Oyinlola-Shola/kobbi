<?php

declare(strict_types=1);

namespace App\Errors;

use App\Constants\UserAccountValidation;
use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

final class EmailAddressAlreadyRegisteredException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct(UserAccountValidation::EMAIL_ALREADY_REGISTERED);
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::EmailAddressAlreadyRegistered;
    }

    public function httpStatusCode(): int
    {
        return Response::HTTP_UNPROCESSABLE_ENTITY;
    }
}
