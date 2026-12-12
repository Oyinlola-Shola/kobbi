<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\PasskeyRepositoryInterface;
use App\Services\Authentication\Utils\PasskeyWebAuthn;

final readonly class BeginPasskeyAuthenticationCommand
{
    public function __construct(private PasskeyRepositoryInterface $passkeys, private PasskeyWebAuthn $webauthn) {}

    public function beginPasskeyAuthentication(?string $binding): array
    {
        $options = $this->webauthn->authenticationOptions();

        return ['challengeId' => $this->passkeys->createChallenge('authentication', null, $options, $binding),
            'publicKey' => json_decode($options, true, flags: JSON_THROW_ON_ERROR)];
    }
}
