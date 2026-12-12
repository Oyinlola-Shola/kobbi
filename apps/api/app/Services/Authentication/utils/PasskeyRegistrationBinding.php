<?php

declare(strict_types=1);

namespace App\Services\Authentication\Utils;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class PasskeyRegistrationBinding
{
    public function __construct(
        private PasskeyRepositoryInterface $passkeys,
        private AuthenticationSessionRepositoryInterface $sessions,
    ) {}

    public function activeBinding(User $user, Request $request): string
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $id = (string) $token->getKey();
            abort_unless($this->passkeys->hasAccessToken($user, $id), 401);

            return hash('sha256', 'token:'.$id);
        }
        abort_unless($request->hasSession() && $this->sessions->isActive($user, $request->session()->getId()), 401);

        return hash('sha256', 'session:'.$request->session()->getId());
    }

    public function binding(User $user, Request $request): string
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            return hash('sha256', 'token:'.$token->getKey());
        }
        abort_unless($request->hasSession(), 401);

        return hash('sha256', 'session:'.$request->session()->getId());
    }
}
