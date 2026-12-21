<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\PasskeyRegistrationBinding;
use App\Services\Authentication\Utils\PasskeyWebAuthn;
use Illuminate\Http\Request;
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
        private PasskeyRegistrationBinding $binding,
    ) {}

    public function beginPasskeyRegistration(User $user, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code, Request $request): array
    {
        return $this->authenticators->withUserLock($user, function () use ($user, $password, $code, $request): array {
            $binding = $this->binding->activeBinding($user, $request);
            $current = $this->users->findUserById($user->id);
            if ($current === null || ! Hash::check($password, $current->password)) {
                throw ValidationException::withMessages(['password' => ValidationErrorMessage::THE_PROVIDED_PASSWORD_IS_INCORRECT]);
            }
            $this->verify->verifyAuthenticator($current, $code);
            $options = $this->webauthn->registrationOptions($current);

            return ['challengeId' => $this->passkeys->createChallenge('registration', $current->id, $options, $binding),
                'publicKey' => json_decode($options, true, flags: JSON_THROW_ON_ERROR)];
        });
    }
}
