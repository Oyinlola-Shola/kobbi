<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Enums\RestrictionAction;
use App\Enums\RestrictionTarget;
use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;
use Illuminate\Validation\ValidationException;

final readonly class ApplyPlatformRestrictionCommand
{
    public function __construct(
        private PlatformRestrictionRepositoryInterface $restrictions,
        private AuthenticatorRepositoryInterface $authenticators,
        private VerifyCredentialsQuery $credentials,
        private VerifyAuthenticatorCommand $verifyAuthenticator,
    ) {}

    public function applyPlatformRestriction(User $actor, RestrictionTarget $target, string $targetId, RestrictionAction $action,
        string $reason, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): array
    {
        return $this->authenticators->withUserLock($actor, function () use ($actor, $target, $targetId, $action, $reason, $password, $code): array {
            $current = $this->credentials->verifyCredentials($actor->email, $password);
            if ($current->id !== $actor->id) {
                throw ValidationException::withMessages(['password' => ValidationErrorMessage::THE_PROVIDED_PASSWORD_IS_INCORRECT]);
            }
            $this->verifyAuthenticator->verifyAuthenticator($current, $code);

            return $this->restrictions->apply($current, $target, $targetId, $action, $reason);
        });
    }
}
