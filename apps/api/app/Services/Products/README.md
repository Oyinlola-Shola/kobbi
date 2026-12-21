# Products service

## Responsibility

Store-owned products: creation, editing, publication, and archiving. Public marketplace product reads return only published products from eligible stores.

## Data ownership

`products`

## Implemented operations

- `GET /api/v1/stores/{storeId}/products` lists the store's products.
- `GET /api/v1/stores/{storeId}/products/{productId}` retrieves a product.
- `GET /api/v1/stores/{storeId}/products/{productId}/variants` lists its variants.
- `POST /api/v1/stores/{storeId}/products` creates a draft product.
- `PATCH /api/v1/stores/{storeId}/products/{productId}` updates a draft.

These operations use `products.manage`, and repository reads and writes are
scoped by both store and product identifiers. Draft image ordering is managed through PUT /api/v1/stores/{storeId}/products/{productId}/images with a mediaFileIds list. Only uploaded product images belonging to the same store are accepted. Stock adjustments belong to Inventory. Draft categories can be replaced using PUT /api/v1/stores/{storeId}/products/{productId}/categories with active category IDs.

Publication accepts a boolean published field and requires a positive price and an uploaded image. DELETE archives the product without removing its records. Archived products cannot be republished. Store eligibility must also be checked by public catalogue reads. Custom variants can be created and renamed on drafts, with a zero-stock inventory record created atomically. DELETE archives a variant with zero on-hand and reserved stock, preserving its history. Public product listings and detail return only products belonging to published stores. Store publication is platform controlled; no store publication workflow is exposed yet. Discovery, search and sponsored ranking remain pending.

## Dependencies

Stores, Categories, Brands, ProductVariants, ProductImages, Moderation.

## Events

- `ProductPublished`
- `ProductUpdated`
- `ProductArchived`

## Authorization boundaries

Store-scoped commands and queries need `products.manage` in the product's store. Products are always loaded by `(storeId, productId)`.
