<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Commands;

use App\Configs\WithdrawalConfiguration;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\WithdrawalStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Interfaces\WithdrawalRepositoryInterface;
use App\Models\StoreWithdrawal;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Support\Str;

final readonly class RequestStoreWithdrawalCommand
{
    public function __construct(private WithdrawalRepositoryInterface $withdrawals, private WithdrawalConfiguration $configuration,
        private StoreConnectedAccountRepositoryInterface $accounts, private PayoutProviderInterface $provider,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post,
        private AuthenticatorRepositoryInterface $authenticators, private VerifyCredentialsQuery $credentials,
        private VerifyAuthenticatorCommand $verify) {}

    public function requestStoreWithdrawal(User $actor, string $storeId, int $amount, string $currency, string $destination, string $key,
        #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): StoreWithdrawal
    {
        $this->withdrawals->authorize($actor, $storeId, true);
        $this->authenticators->withUserLock($actor, function () use ($actor, $password, $code): void {
            $current = $this->credentials->verifyCredentials($actor->email, $password);
            $this->verify->verifyAuthenticator($current, $code);
        });
        $key = hash('sha256', $key);
        $fingerprint = hash('sha256', json_encode([$amount, $currency, $destination], JSON_THROW_ON_ERROR));
        $existing = $this->withdrawals->existing($storeId, $key);
        if ($existing !== null) {
            return $this->replay($existing, $fingerprint);
        }
        if (! $this->configuration->enabled() || $amount <= 0 || $amount > $this->configuration->maximumRequest()
            || $amount > PHP_INT_MAX - $this->configuration->feeReserve()) {
            throw new RequestConflictException();
        }
        $reference = $this->accounts->findForStore($storeId)?->provider_account_reference;
        if (! is_string($reference) || $reference === '') {
            throw new RequestConflictException();
        }
        $target = $this->provider->destination($reference, $destination);
        if (! $target->usable || $target->currency !== $currency) {
            throw new RequestConflictException();
        }

        return $this->withdrawals->transaction(function () use ($actor, $storeId, $amount, $currency, $destination, $key, $fingerprint, $reference): StoreWithdrawal {
            $this->withdrawals->lockStore($storeId);
            $this->withdrawals->authorize($actor, $storeId, true);
            $existing = $this->withdrawals->existing($storeId, $key);
            if ($existing !== null) {
                return $this->replay($existing, $fingerprint);
            }
            $daily = $this->withdrawals->dailyRequested($storeId, $currency);
            if ($amount > $this->configuration->dailyLimit() || $daily > $this->configuration->dailyLimit() - $amount) {
                throw new RequestConflictException();
            }
            $id = (string) Str::uuid();
            $reserved = $amount + $this->configuration->feeReserve();
            $accounts = $this->wallets->provisionWallet($storeId, $currency)->accounts->keyBy(fn ($account) => $account->type->value);
            $money = Money::fromMinorUnits($reserved, $currency);
            $transaction = $this->post->postLedgerTransaction('withdrawal-reserve:'.$id, 'withdrawal-reserve:'.$id, [
                new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Debit, $money),
                new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawalPending->value]->id, LedgerEntrySide::Credit, $money),
            ]);

            return $this->withdrawals->create(['id' => $id, 'store_id' => $storeId, 'requested_by' => $actor->id,
                'idempotency_key' => $key, 'fingerprint' => $fingerprint, 'reference' => 'KOBBI-WD-'.$id,
                'account_reference' => $reference, 'destination_reference' => $destination, 'currency' => $currency,
                'amount_minor' => $amount, 'reserved_minor' => $reserved, 'status' => WithdrawalStatus::Requested,
                'reservation_transaction_id' => $transaction->id]);
        });
    }

    private function replay(StoreWithdrawal $withdrawal, string $fingerprint): StoreWithdrawal
    {
        if (! hash_equals($withdrawal->fingerprint, $fingerprint)) {
            throw new RequestConflictException();
        }

        return $withdrawal;
    }
}
