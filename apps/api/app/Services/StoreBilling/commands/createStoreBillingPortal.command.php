<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Errors\RequestConflictException;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;
use App\Utils\SecureRedirectUrl;
use Illuminate\Support\Str;

final readonly class CreateStoreBillingPortalCommand
{
    public function __construct(private StoreSubscriptionRepositoryInterface $subscriptions,
        private StoreSubscriptionProviderInterface $provider, private AuthenticatorRepositoryInterface $authenticators,
        private VerifyCredentialsQuery $credentials, private VerifyAuthenticatorCommand $verify) {}

    public function createStoreBillingPortal(User $owner, string $storeId, #[\SensitiveParameter] string $password,
        #[\SensitiveParameter] ?string $code): string
    {
        $subscription = $this->subscriptions->owned($owner, $storeId);
        if ($subscription === null || $subscription->requested_by !== $owner->id || ! is_string($subscription->customer_reference)) {
            throw new RequestConflictException();
        }
        $this->authenticators->withUserLock($owner, function () use ($owner, $password, $code): void {
            $current = $this->credentials->verifyCredentials($owner->email, $password);
            $this->verify->verifyAuthenticator($current, $code);
        });

        return SecureRedirectUrl::validate($this->provider->portal($subscription->customer_reference, (string) Str::uuid()));
    }
}
