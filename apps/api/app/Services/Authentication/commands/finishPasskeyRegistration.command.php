<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\PasskeyRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\PasskeyWebAuthn;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class FinishPasskeyRegistrationCommand
{
    public function __construct(private PasskeyRepositoryInterface $passkeys, private PasskeyWebAuthn $webauthn) {}

    public function finishPasskeyRegistration(User $user, string $challengeId, array $response, string $label): void
    {
        $options = $this->passkeys->consumeChallenge($challengeId, 'registration', $user->id);
        if ($options === null) {
            throw ValidationException::withMessages(['challengeId' => 'The challenge is invalid or expired.']);
        }
        try {
            $credential = $this->webauthn->credential($response);
            $record = $this->webauthn->register($credential, $options);
            if (! hash_equals($credential->rawId, $record->publicKeyCredentialId)
                || ! hash_equals($user->id, $record->userHandle)) {
                throw new \InvalidArgumentException();
            }
        } catch (Throwable) {
            throw ValidationException::withMessages(['credential' => 'The passkey response is invalid.']);
        }
        abort_unless($this->passkeys->add(
            $user, hash('sha256', $record->publicKeyCredentialId), $this->webauthn->serialize($record), $label,
        ), 409, 'This passkey is already registered.');
    }
}
