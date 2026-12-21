<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

final class MediaStillAttachedException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Detach this media from its store or product before removing it.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::MediaStillAttached;
    }

    public function httpStatusCode(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
