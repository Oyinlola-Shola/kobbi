# Public discovery

All routes are relative to `/api/v1`. Public reads return eligible published
stores and products with active variants, inventory records and public images.
Private media and exact stock quantities are excluded.

| Endpoint | Current behavior |
| --- | --- |
| `GET /discovery/categories` | Active category navigation |
| `GET /discovery/categories/{categorySlug}` | Category landing data |
| `GET /discovery/index` | Published store slugs, eligible product paths and active category slugs |
| `GET /discovery/deals` | Products with an active discounted variant |
| `GET /discovery/home` | Product groups, store previews and curation from published collections |
| `GET /discovery/feed` | Cursor-paginated eligible products |
| `GET /search/suggestions?q=&store=` | Public suggestions, optionally store-scoped |
| `GET /stores/{storeSlug}` | Public store profile, cover, appearance defaults and collections |
| `GET /stores/{storeSlug}/products` | Filtered, sorted product summaries |
| `GET /stores/{storeSlug}/products/{productSlug}` | Product detail, variants, gallery and same-store recommendations |

Product summaries include the average published review rating and review count. Products without reviews have a null rating and zero count.

Home sections depend on eligible published content and may be empty. Curation
uses published collections, and the category store rail can be null. Verified-purchase reviews are available through `GET /products/{productId}/reviews`. Sponsored placements use a separate gated rail with funded campaigns and verifiable event attribution. See [advertising](advertising-and-realtime.md).

Authenticated users can follow or unfollow through
`PUT` or `DELETE /discovery/follows/{storeSlug}`, set `searchOptIn` through
`PUT /discovery/personalization`, and record a completed search through
`POST /discovery/search-activity` with `query`. Opting out deletes stored search
activity. Suggestions do not record activity. Guests receive chronological
results; the server ranks signed-in feeds using permitted signals.

`POST /carts` accepts `{ lines: [{ productIdentifier, quantity }] }` and
returns store-separated quotes. Prices come from the lowest-priced active
variant with inventory. Duplicate identifiers, unavailable products,
insufficient stock and mixed currencies within a store are rejected. Quoting
does not reserve stock or persist a cart.
