<?php

declare(strict_types=1);

namespace App\Services\Advertising\Commands;

use App\Configs\AdvertisingConfiguration;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Errors\RequestConflictException;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;

final readonly class FundAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingPlacementRepositoryInterface $placements, private AdvertisingConfiguration $config,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post) {}

    public function fundAdvertisingCampaign(User $actor, string $storeId, string $id, int $amount, string $key): AdvertisingCampaign
    {
        return $this->placements->transaction(function () use ($actor, $storeId, $id, $amount, $key): AdvertisingCampaign {
            $this->placements->authorizeFunding($actor, $storeId);
            $campaign = $this->placements->lockCampaign($id, $storeId);
            $key = hash('sha256', $storeId.':'.$key);
            $existing = $this->placements->funding($key);
            if ($existing !== null) {
                if ($existing->campaign_id !== $id || (int) $existing->amount_minor !== $amount) {
                    throw new RequestConflictException();
                }

                return $campaign;
            }
            if (! $this->config->enabled() || ! $this->placements->eligible($campaign) || $amount <= 0
                || $amount > min($campaign->budget_minor, $this->config->maximumBudget()) - $campaign->funded_minor - $this->placements->reservedCheckoutAmount($id)) {
                throw new RequestConflictException();
            }
            $accounts = $this->wallets->provisionWallet($storeId, $campaign->currency)->accounts->keyBy(fn ($account) => $account->type->value);
            $money = Money::fromMinorUnits($amount, $campaign->currency);
            $transaction = $this->post->postLedgerTransaction('advertising-fund:'.$key, 'advertising-fund:'.$key, [
                new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Debit, $money),
                new LedgerPostingLine($accounts[LedgerAccountType::AdvertisingPrepaid->value]->id, LedgerEntrySide::Credit, $money),
            ]);
            $this->placements->recordFunding($campaign, $key, $amount, $transaction->id);

            return $campaign;
        });
    }
}
