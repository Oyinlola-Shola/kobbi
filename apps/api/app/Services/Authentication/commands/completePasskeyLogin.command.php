<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use Illuminate\Auth\AuthenticationException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class CompletePasskeyLoginCommand
{
    public function __construct(
        private FinishPasskeyAuthenticationCommand $verify,
        private UserRepositoryInterface $users,
        private PlatformRestrictionRepositoryInterface $restrictions,
        private AuthenticationSessionRepositoryInterface $sessions,
    ) {}

    public function completePasskeyLogin(string $mode, string $challengeId, array $credential, ?string $deviceName, Request $request): User|string
    {
        $binding = $mode === 'session' ? $this->sessionBinding($request) : null;

        return $this->verify->finishPasskeyAuthentication($challengeId, $credential, $binding, function (User $user) use ($mode, $deviceName, $request): User|string {
            if ($this->restrictions->isUserRestricted($user->id)) {
                throw new AuthenticationException();
            }
            if ($mode === 'token') {
                return $this->users->createAuthenticationToken($user, $deviceName);
            }
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $this->sessions->register($user, $request->session()->getId(), $request->userAgent(), $request->ip());

            return $user;
        });
    }

    private function sessionBinding(Request $request): string
    {
        abort_unless($request->hasSession(), 400, ValidationErrorMessage::FIRST_PARTY_SESSION_REQUIRED);

        return hash('sha256', $request->session()->getId());
    }
}
