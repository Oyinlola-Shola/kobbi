<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\PasskeyRegistrationBinding;
use App\Services\Authentication\Utils\PasskeyWebAuthn;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Webauthn\Exception\WebauthnException;

final readonly class FinishPasskeyRegistrationCommand
{
    public function __construct(
        private PasskeyRepositoryInterface $passkeys,
        private PasskeyWebAuthn $webauthn,
        private AuthenticatorRepositoryInterface $authenticators,
        private PasskeyRegistrationBinding $binding,
    ) {}

    public function finishPasskeyRegistration(User $user, string $challengeId, array $response, string $label, Request $request): void
    {
        $binding = $this->binding->binding($user, $request);
        $options = $this->passkeys->consumeChallenge($challengeId, 'registration', $user->id, $binding);
        if ($options === null) {
            throw ValidationException::withMessages(['challengeId' => ValidationErrorMessage::PASSKEY_CHALLENGE_INVALID]);
        }
        try {
            $credential = $this->webauthn->credential($response);
            $record = $this->webauthn->register($credential, $options);
            if (! hash_equals($credential->rawId, $record->publicKeyCredentialId)
                || ! hash_equals($user->id, $record->userHandle)) {
                throw new \InvalidArgumentException;
            }
        } catch (WebauthnException|\InvalidArgumentException|\RangeException|\JsonException) {
            throw ValidationException::withMessages(['credential' => ValidationErrorMessage::PASSKEY_RESPONSE_INVALID]);
        }
        $this->authenticators->withUserLock($user, function () use ($user, $request, $record, $label): void {
            $this->binding->activeBinding($user, $request);
            abort_unless($this->passkeys->add(
                $user, hash('sha256', $record->publicKeyCredentialId), $this->webauthn->serialize($record), $label,
            ), 409, 'This passkey is already registered.');
        });
    }
}
