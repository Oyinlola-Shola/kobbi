<?php

declare(strict_types=1);

namespace App\Services\Authentication\Utils;

use Closure;
use PragmaRX\Google2FA\Google2FA;

final readonly class AuthenticatorCodeVerifier
{
    public function __construct(private Google2FA $totp) {}

    public function forCode(#[\SensitiveParameter] ?string $code): Closure
    {
        return fn (#[\SensitiveParameter] string $secret, ?int $lastUsedStep): int|false => $code === null
            ? false
            : $this->totp->verifyKeyNewer($secret, $code, $lastUsedStep ?? 0, 1);
    }
}
