<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\PasskeyWebAuthn;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class BeginPasskeyRegistrationCommand
{
    public function __construct(
        private AuthenticatorRepositoryInterface $authenticators,
        private UserRepositoryInterface $users,
        private PasskeyRepositoryInterface $passkeys,
        private VerifyAuthenticatorCommand $verify,
        private PasskeyWebAuthn $webauthn,
    ) {}

    public function beginPasskeyRegistration(User $user, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): array
    {
        return $this->authenticators->withUserLock($user, function () use ($user, $password, $code): array {
            $current = $this->users->findUserById($user->id);
            if ($current === null || ! Hash::check($password, $current->password)) {
                throw ValidationException::withMessages(['password' => 'The provided password is incorrect.']);
            }
            $this->verify->verifyAuthenticator($current, $code);
            $options = $this->webauthn->registrationOptions($current);

            return ['challengeId' => $this->passkeys->createChallenge('registration', $current->id, $options),
                'publicKey' => json_decode($options, true, flags: JSON_THROW_ON_ERROR)];
        });
    }
}
