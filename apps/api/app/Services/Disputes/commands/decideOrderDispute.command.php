<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use App\Services\Refunds\Commands\AuthorizeBuyerRefundCommand;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;

final readonly class DecideOrderDisputeCommand
{
    public function __construct(private AuthenticatorRepositoryInterface $authenticators, private VerifyCredentialsQuery $credentials,
        private VerifyAuthenticatorCommand $verify, private ResolveOrderDisputeForSellerCommand $sellerResolution,
        private AuthorizeBuyerRefundCommand $buyerResolution) {}

    public function decideOrderDispute(User $actor, string $disputeId, string $resolution, string $reason,
        #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): array
    {
        return $this->authenticators->withUserLock($actor, function () use ($actor, $disputeId, $resolution, $reason, $password, $code): array {
            $current = $this->credentials->verifyCredentials($actor->email, $password);
            $this->verify->verifyAuthenticator($current, $code);

            if ($resolution === 'buyer') {
                return $this->buyerResolution->authorizeBuyerRefund($current, $disputeId, $reason);
            }

            return $this->sellerResolution->resolveOrderDisputeForSeller($current, $disputeId, $reason);
        });
    }
}
