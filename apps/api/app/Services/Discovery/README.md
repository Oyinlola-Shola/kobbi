# Discovery service

## Responsibility

Composes the global marketplace homepage and store discovery from organic rankings, deals, trending items, recommendations, and clearly labelled sponsored slots. Each product keeps its store identity.

## Data ownership

None. It is a composition service.

## Commands

- none

## Queries

- `getMarketplaceHomepageSections`
- `getStoreDiscoveryListing`
- `getCategoryDiscoveryFeed`

## Dependencies

ProductRanking, StoreRanking, Trending, Recommendations, Discounts, Advertising, RecentlyViewed.

## Events

- none

## Authorization boundaries

Public. Returns only public data from eligible stores and products.
