# Advertising service

## Responsibility

Coordinates the advertising pipeline. Selects eligible sponsored items for placements, always flagged `isSponsored`. Campaign lifecycle details live in AdCampaigns, AdPlacements, AdImpressions, AdClicks, and AdConversions. Diagram: `docs/diagrams/advertising-lifecycle.mmd`.

## Data ownership

None directly. It reads campaigns and placements.

## Commands

- `recordSponsoredPlacementServed` (delegates to AdImpressions)

## Queries

- `getSponsoredItemsForPlacement`

## Dependencies

AdCampaigns, AdPlacements, Products, Inventory, Stores.

## Events

- none

## Authorization boundaries

Campaign management needs `advertising.manage` in the campaign's store. A promoted product must belong to the campaign's store. Approval needs administration. Sponsored results never enter the organic ranking.
