<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class MediaUploadVerificationFailedException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The uploaded object did not match the requested media constraints.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::MediaUploadVerificationFailed;
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}
