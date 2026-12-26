<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;

final readonly class DecideOrderDisputeCommand
{
    public function __construct(private AuthenticatorRepositoryInterface $authenticators, private VerifyCredentialsQuery $credentials,
        private VerifyAuthenticatorCommand $verify, private ResolveOrderDisputeForSellerCommand $sellerResolution) {}

    public function decideOrderDispute(User $actor, string $disputeId, string $reason,
        #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): array
    {
        return $this->authenticators->withUserLock($actor, function () use ($actor, $disputeId, $reason, $password, $code): array {
            $current = $this->credentials->verifyCredentials($actor->email, $password);
            $this->verify->verifyAuthenticator($current, $code);

            return $this->sellerResolution->resolveOrderDisputeForSeller($current, $disputeId, $reason);
        });
    }
}
