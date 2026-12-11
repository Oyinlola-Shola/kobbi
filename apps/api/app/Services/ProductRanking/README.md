# ProductRanking service

## Responsibility

Organic product ranking with adjustable weights, computed from precomputed signals. It never includes paid placement.

## Data ownership

`product_ranking_signals`, `product_ranking_weights`

## Commands

- `recalculateProductRankingSignals` (queued)
- `updateProductRankingWeights` (administration)

## Queries

- `getRankedMarketplaceProducts`
- `calculateOrganicProductRankingScore`

## Dependencies

Products, Inventory, Ratings, Orders, Stores, StoreRanking.

## Events

- none

## Authorization boundaries

Weights are changed only by administrators, with an audit log. Ranking factors are relevance, product quality, store quality, popularity, sales, conversion, availability, freshness, reviews, geography, and promotion eligibility. Each factor has a configurable weight, so tuning needs no code changes.
