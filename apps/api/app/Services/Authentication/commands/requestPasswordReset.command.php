<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Jobs\SendPasswordResetLink;

final readonly class RequestPasswordResetCommand
{
    public function requestPasswordReset(string $email): void
    {
        SendPasswordResetLink::dispatch($email);
    }
}
