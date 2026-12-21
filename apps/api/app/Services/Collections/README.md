# Collections service

## Responsibility

Store-owned product groupings with validated product membership and explicit ordering.

## Commands

- `createStoreCollection` creates a draft collection and its ordered product links in one transaction.
- `updateStoreCollection` changes draft details and replaces ordered membership atomically.
- `publishStoreCollection` publishes a collection only when it has at least one product and every linked product is published.
- `unpublishStoreCollection` returns a published collection to draft.

## Queries

- `listStoreCollections` returns collections and ordered products for an active store owner.

## Authorization boundaries

All current collection routes require an active owner membership. Product links must reference non-archived products in the same store. Public store product reads require a published collection when a collection filter is supplied.
