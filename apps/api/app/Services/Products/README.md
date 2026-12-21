# Products service

## Responsibility

Store-owned products: creation, editing, publication, and archiving. Public marketplace product reads return only published products from eligible stores.

## Data ownership

`products`

## Commands

- `createProductDraft` creates one default variant, integer minor-unit price, initial inventory, initial stock movement, and ordered media references atomically.
- `updateProductDraft` changes draft identity and price, records stock adjustments with a reason, and writes a slug redirect on rename.
- `publishProduct` validates that every active variant uses the same currency and has inventory, and that the product has at least one verified public image; `unpublishProduct` returns a published product to draft. `archiveProduct` preserves the product and variant rows for historical order references.

## Queries

- `getProduct` (store-scoped)
- `getStoreProductCatalog` (store-scoped)
- `getMarketplaceProduct` (public)
- `getStoreProducts` (public)
- `listPublishedStoreProducts` resolves a persisted store slug and returns only published products with active variants, inventory records, and verified public images; exact inventory is not included.

## Dependencies

Stores, Categories, Brands, ProductVariants, ProductImages, Inventory, Media.

## Current API surface

The store owner can list, create, and update drafts through `/stores/{storeId}/products/drafts`. Draft creation requires completed same-store public product images and creates a default variant and inventory item. A draft owner can add, update, and archive custom same-currency variants with store-scoped unique SKUs and independent inventory; active variants must share one currency and archived rows are retained. Draft updates can replace the ordered image list; rename redirects are store-scoped. Public product summaries are available at `/stores/{storeSlug}/products`, product detail at `/stores/{storeSlug}/products/{productSlug}`, and store profiles at `/stores/{storeSlug}`. Review data is not yet available. Owner-scoped collection management is documented in the Collections service.

## Authorization boundaries

Store-scoped commands and queries need `products.manage` in the product's store. Products are always loaded by `(storeId, productId)`.
