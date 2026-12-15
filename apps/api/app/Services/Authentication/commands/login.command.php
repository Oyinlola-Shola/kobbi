<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class LoginCommand
{
    public function __construct(
        private VerifyCredentialsQuery $credentials,
        private AuthenticationSessionRepositoryInterface $sessions,
        private AuthenticatorRepositoryInterface $authenticators,
        private VerifyAuthenticatorCommand $verifyAuthenticator,
        private UserRepositoryInterface $users,
    ) {}

    public function login(string $email, #[\SensitiveParameter] string $password, Request $request, #[\SensitiveParameter] ?string $code = null): User
    {
        abort_unless($request->hasSession(), 400, ValidationErrorMessage::FIRST_PARTY_SESSION_REQUIRED);
        $user = $this->credentials->verifyCredentials($email, $password);

        return $this->authenticators->withUserLock($user, function () use ($email, $password, $request, $code): User {
            $user = $this->credentials->verifyCredentials($email, $password);
            $this->verifyAuthenticator->verifyAuthenticator($user, $code);
            $this->users->rehashPasswordIfNeeded($user, $password);
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $this->sessions->register($user, $request->session()->getId(), $request->userAgent(), $request->ip());

            return $user;
        });
    }
}
