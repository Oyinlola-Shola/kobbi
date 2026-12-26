<?php

declare(strict_types=1);

namespace App\Services\Advertising\Commands;

use App\Configs\AdvertisingConfiguration;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Errors\RequestConflictException;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

final readonly class RecordSponsoredEventCommand
{
    public function __construct(private AdvertisingPlacementRepositoryInterface $placements, private AdvertisingConfiguration $config,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post) {}

    public function recordSponsoredEvent(string $token, string $type): void
    {
        try {
            $claims = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            throw ValidationException::withMessages(['token' => ['Invalid serving token.']]);
        }
        if (! is_array($claims) || ! isset($claims['campaign'], $claims['serving'], $claims['expires'], $claims[$type])
            || $claims['expires'] < now()->timestamp || ! in_array($type, ['impression', 'click'], true)) {
            throw ValidationException::withMessages(['token' => ['Expired or invalid serving token.']]);
        }
        $this->placements->transaction(function () use ($claims, $type): void {
            $campaign = $this->placements->lockCampaign($claims['campaign']);
            if ($this->placements->event($claims['serving'], $type) !== null) {
                return;
            }
            $amount = $claims[$type];
            if (! $this->config->enabled() || ! $this->placements->eligible($campaign) || ! is_int($amount) || $amount <= 0
                || $amount > $campaign->funded_minor - $campaign->spent_minor
                || ($type === 'click' && $this->placements->event($claims['serving'], 'impression') === null)) {
                throw new RequestConflictException();
            }
            $accounts = $this->wallets->provisionWallet($campaign->store_id, $campaign->currency)->accounts->keyBy(fn ($account) => $account->type->value);
            $revenue = $this->wallets->platformAccount(LedgerAccountType::PlatformAdvertisingRevenue, $campaign->currency);
            $money = Money::fromMinorUnits($amount, $campaign->currency);
            $reference = 'advertising-event:'.$claims['serving'].':'.$type;
            $transaction = $this->post->postLedgerTransaction($reference, $reference, [
                new LedgerPostingLine($accounts[LedgerAccountType::AdvertisingPrepaid->value]->id, LedgerEntrySide::Debit, $money),
                new LedgerPostingLine($revenue->id, LedgerEntrySide::Credit, $money),
            ]);
            $this->placements->recordEvent($campaign, $claims['serving'], $type, $amount, $transaction->id);
        });
    }
}
