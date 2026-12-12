<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\PasskeyWebAuthn;
use Closure;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class FinishPasskeyAuthenticationCommand
{
    public function __construct(
        private PasskeyRepositoryInterface $passkeys,
        private UserRepositoryInterface $users,
        private PasskeyWebAuthn $webauthn,
    ) {}

    public function finishPasskeyAuthentication(string $challengeId, array $response, ?string $binding, Closure $complete): mixed
    {
        $options = $this->passkeys->consumeChallenge($challengeId, 'authentication', null, $binding);
        if ($options === null) {
            throw ValidationException::withMessages(['challengeId' => 'The challenge is invalid or expired.']);
        }
        try {
            $credential = $this->webauthn->credential($response);
        } catch (Throwable) {
            throw ValidationException::withMessages(['credential' => 'The passkey response is invalid.']);
        }
        $result = $this->passkeys->withCredential(hash('sha256', $credential->rawId), function ($stored) use ($credential, $options, $complete) {
            try {
                $record = $this->webauthn->authenticate($credential, $options, $stored->record);
                if (! hash_equals($stored->user_id, $record->userHandle)) {
                    throw new \InvalidArgumentException();
                }
            } catch (Throwable) {
                throw ValidationException::withMessages(['credential' => 'The passkey response is invalid.']);
            }
            $user = $this->users->findUserById($stored->user_id);
            abort_if($user === null, 401);

            return [$complete($user), $this->webauthn->serialize($record)];
        });
        if ($result === null) {
            throw ValidationException::withMessages(['credential' => 'The passkey response is invalid.']);
        }

        return $result;
    }
}
