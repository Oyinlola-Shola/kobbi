<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class AccountMailUnavailableException extends ServiceUnavailableHttpException
{
    public function __construct()
    {
        parent::__construct(null, 'Account email delivery is unavailable.');
    }
}
