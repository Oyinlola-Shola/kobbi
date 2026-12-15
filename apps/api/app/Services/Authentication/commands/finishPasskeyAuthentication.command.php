<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Services\Authentication\Utils\PasskeyWebAuthn;
use Closure;
use Illuminate\Validation\ValidationException;
use Webauthn\Exception\WebauthnException;

final readonly class FinishPasskeyAuthenticationCommand
{
    public function __construct(
        private PasskeyRepositoryInterface $passkeys,
        private AuthenticatorRepositoryInterface $authenticators,
        private UserRepositoryInterface $users,
        private PasskeyWebAuthn $webauthn,
    ) {}

    public function finishPasskeyAuthentication(string $challengeId, array $response, ?string $binding, Closure $complete): mixed
    {
        $options = $this->passkeys->consumeChallenge($challengeId, 'authentication', null, $binding);
        if ($options === null) {
            throw ValidationException::withMessages(['challengeId' => ValidationErrorMessage::PASSKEY_CHALLENGE_INVALID]);
        }
        try {
            $credential = $this->webauthn->credential($response);
        } catch (WebauthnException|\InvalidArgumentException|\RangeException|\JsonException) {
            throw ValidationException::withMessages(['credential' => ValidationErrorMessage::PASSKEY_RESPONSE_INVALID]);
        }
        $credentialId = hash('sha256', $credential->rawId);
        $ownerId = $this->passkeys->findOwnerId($credentialId);
        $user = $ownerId === null ? null : $this->users->findUserById($ownerId);
        if ($user === null) {
            throw ValidationException::withMessages(['credential' => ValidationErrorMessage::PASSKEY_RESPONSE_INVALID]);
        }
        $result = $this->authenticators->withUserLock($user, fn () => $this->passkeys->withCredential(
            $user, $credentialId, function ($stored) use ($user, $credential, $options, $complete) {
                try {
                    $record = $this->webauthn->authenticate($credential, $options, $stored->record);
                    if (! hash_equals($stored->user_id, $record->userHandle)) {
                        throw new \InvalidArgumentException;
                    }
                } catch (WebauthnException|\InvalidArgumentException|\RangeException) {
                    throw ValidationException::withMessages(['credential' => ValidationErrorMessage::PASSKEY_RESPONSE_INVALID]);
                }

                return [$complete($user), $this->webauthn->serialize($record)];
            }));
        if ($result === null) {
            throw ValidationException::withMessages(['credential' => ValidationErrorMessage::PASSKEY_RESPONSE_INVALID]);
        }

        return $result;
    }
}
