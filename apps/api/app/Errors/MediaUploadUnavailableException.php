<?php

declare(strict_types=1);

namespace App\Errors;

use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class MediaUploadUnavailableException extends ServiceUnavailableHttpException
{
    public function __construct()
    {
        parent::__construct(null, 'Media upload is temporarily unavailable.');
    }
}
