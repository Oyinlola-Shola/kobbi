<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;

final readonly class PauseAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository,
        private AdvertisingPlacementRepositoryInterface $placements, private WalletLedgerRepositoryInterface $wallets,
        private PostLedgerTransactionCommand $post) {}

    public function pauseAdvertisingCampaign(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        return $this->placements->transaction(function () use ($actor, $storeId, $id): AdvertisingCampaign {
            $this->placements->lockCampaign($id, $storeId);
            $campaign = $this->repository->pause($actor, $storeId, $id);
            if ($this->placements->hasExternalFunding($id)) {
                return $campaign;
            }
            $remaining = $campaign->funded_minor - $campaign->spent_minor;
            if ($remaining > 0) {
                $accounts = $this->wallets->provisionWallet($storeId, $campaign->currency)->accounts->keyBy(fn ($a) => $a->type->value);
                $money = Money::fromMinorUnits($remaining, $campaign->currency);
                $this->post->postLedgerTransaction('advertising-return:'.$id, 'advertising-return:'.$id, [
                    new LedgerPostingLine($accounts[LedgerAccountType::AdvertisingPrepaid->value]->id, LedgerEntrySide::Debit, $money),
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Credit, $money),
                ]);
                $this->placements->returnUnusedFunding($campaign);
            }

            return $campaign;
        });
    }
}
