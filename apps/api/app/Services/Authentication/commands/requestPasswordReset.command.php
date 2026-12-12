<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Exceptions\AccountMailUnavailableException;
use App\Jobs\SendPasswordResetLink;

final readonly class RequestPasswordResetCommand
{
    public function requestPasswordReset(string $email): void
    {
        try {
            SendPasswordResetLink::dispatch($email);
        } catch (AccountMailUnavailableException) {
            return;
        }
    }
}
