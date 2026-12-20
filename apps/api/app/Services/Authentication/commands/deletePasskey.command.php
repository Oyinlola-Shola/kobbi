<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class DeletePasskeyCommand
{
    public function __construct(
        private AuthenticatorRepositoryInterface $authenticators,
        private UserRepositoryInterface $users,
        private PasskeyRepositoryInterface $passkeys,
        private VerifyAuthenticatorCommand $verify,
    ) {}

    public function deletePasskey(User $user, string $id, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): void
    {
        $this->authenticators->withUserLock($user, function () use ($user, $id, $password, $code): void {
            $current = $this->users->findUserById($user->id);
            if ($current === null || ! Hash::check($password, $current->password)) {
                throw ValidationException::withMessages(['password' => ValidationErrorMessage::THE_PROVIDED_PASSWORD_IS_INCORRECT]);
            }
            $this->verify->verifyAuthenticator($current, $code);
            abort_unless($this->passkeys->delete($current, $id), 404);
        });
    }
}
