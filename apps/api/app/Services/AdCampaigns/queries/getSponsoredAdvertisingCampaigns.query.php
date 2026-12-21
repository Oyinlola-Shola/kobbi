<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Queries;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Utils\AdvertisingServingToken;

final readonly class GetSponsoredAdvertisingCampaignsQuery
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns, private AdvertisingServingToken $tokens) {}

    public function getSponsoredAdvertisingCampaigns(string $placement, ?string $search, ?string $productId): array
    {
        return array_map(fn (object $campaign): array => [
            'campaignId' => $campaign->id, 'productId' => $campaign->product_id, 'productSlug' => $campaign->product_slug,
            'storeSlug' => $campaign->store_slug, 'title' => $campaign->product_name ?? $campaign->store_name,
            'isSponsored' => true, 'servingToken' => $this->tokens->issue($campaign->id, $placement),
        ], $this->campaigns->getSponsoredAdvertisingCampaigns($placement, $search, $productId));
    }
}
