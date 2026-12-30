<?php

declare(strict_types=1);

namespace App\Services\Advertising\Queries;

use App\Configs\AdvertisingConfiguration;
use App\Constants\CatalogueLimits;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\PublicCatalogueRepositoryInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

final readonly class ListSponsoredPlacementsQuery
{
    public function __construct(private AdvertisingPlacementRepositoryInterface $placements, private AdvertisingConfiguration $config,
        private PublicCatalogueRepositoryInterface $catalogue) {}

    public function listSponsoredPlacements(): array
    {
        if (! $this->config->enabled()) {
            return [];
        }
        $campaigns = $this->placements->placements(CatalogueLimits::HOME_PRODUCTS_PER_CATEGORY);
        $products = $this->catalogue->findCartProducts($campaigns->pluck('product_id')->all())->keyBy('id');
        $results = [];
        foreach ($campaigns as $campaign) {
            $product = $products->get($campaign->product_id);
            if ($product === null || $product->store_id !== $campaign->store_id) {
                continue;
            }
            $token = Crypt::encryptString(json_encode(['campaign' => $campaign->id, 'serving' => (string) Str::uuid(),
                'expires' => now()->addMinutes(15)->timestamp, 'impression' => $this->config->price('impression'),
                'click' => $this->config->price('click')], JSON_THROW_ON_ERROR));
            $results[] = ['product' => $product, 'token' => $token];
        }

        return $results;
    }
}
