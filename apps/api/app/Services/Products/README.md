# Products service

## Responsibility

Store-owned products: creation, editing, publication, and archiving. Public marketplace product reads return only published products from eligible stores.

## Data ownership

`products`

## Commands

- `createProduct`
- `updateProduct`
- `publishProduct`
- `archiveProduct`

## Queries

- `getProduct` (store-scoped)
- `getStoreProductCatalog` (store-scoped)
- `getMarketplaceProduct` (public)
- `getStoreProducts` (public)

## Dependencies

Stores, Categories, Brands, ProductVariants, ProductImages, Moderation.

## Events

- `ProductPublished`
- `ProductUpdated`
- `ProductArchived`

## Authorization boundaries

Store-scoped commands and queries need `products.manage` in the product's store. Products are always loaded by `(storeId, productId)`.
