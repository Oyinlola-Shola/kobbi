# Public discovery

The v1 discovery endpoints return public data in a `data` envelope.

| Endpoint | Current behavior |
| --- | --- |
| `GET /discovery/categories` | Active category navigation |
| `GET /discovery/categories/{categorySlug}` | Active category, children and recently published eligible products |
| `GET /discovery/index` | All published store slugs, eligible product paths and active category slugs |
| `GET /discovery/deals` | Eligible products with an active discounted variant |
| `GET /discovery/home` | Category product groups and headline images from eligible products |
| `GET /search/suggestions?q=&store=` | Public suggestions, optionally scoped to a store |

Product eligibility requires a published store and product, an active variant with inventory, and an uploaded public product image. Private media is excluded.

Home hero campaigns, store rankings, spotlight groups and curated collections have no backing selection data yet and return empty values. Category editorial, rating, bestseller and curation sections likewise remain empty until their data sources exist.

Public store profiles expose published collections and public cover media. Appearance is returned when the store has saved theme fields. Product detail includes active variants, public galleries and eligible same-store recommendations. Profile presentation fields and review data are not yet available.

`POST /carts` accepts `{ lines: [{ productIdentifier, quantity }] }` and returns store-separated carts. Prices come from the lowest-priced active variant with inventory. Unavailable products, duplicate identifiers, insufficient stock and mixed currencies within a store are rejected. Pricing does not reserve stock.

The cursor feed ranks eligible products by the authenticated user's followed stores and recent opted-in search terms. Guests receive the catalogue ordered by creation time. Authenticated users can follow or unfollow through `PUT` or `DELETE /discovery/follows/{storeSlug}`, set `searchOptIn` through `PUT /discovery/personalization`, and submit completed searches through `POST /discovery/search-activity` with a `query` field. Opting out deletes stored search activity. Search suggestions do not record activity.
