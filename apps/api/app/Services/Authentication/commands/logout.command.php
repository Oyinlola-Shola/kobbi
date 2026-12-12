<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class LogoutCommand
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuthenticationSessionRepositoryInterface $sessions,
        private AuthenticatorRepositoryInterface $authenticators,
    ) {}

    public function logout(Request $request): void
    {
        $user = $request->user();
        assert($user instanceof User);
        $this->authenticators->withUserLock($user, function () use ($user, $request): void {
            $this->users->revokeAuthenticationToken($user);
            if ($request->hasSession()) {
                $this->sessions->revokeCurrent($user, $request->session()->getId());
            }
        });
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
