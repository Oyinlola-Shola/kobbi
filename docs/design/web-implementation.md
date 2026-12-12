# Web implementation of the Shop-style storefront

Part of the [Kobbi design guide](design.md). This page explains how `apps/web` reproduces the shop.com storefront, desktop (1280px) and mobile (390px), with mock data.

## How it was measured

Every page was captured from shop.com in a headless browser at 1280 × 800 and on an iPhone 13 profile. The computed styles, positions, and Tailwind class lists of each element, plus shop.com's root CSS variables, were exported and used as the source of truth for sizes, spacing, radii, shadows, colours, and type. The Kobbi pages were then captured at the same sizes and compared side by side, section by section.

## Pages

| Route | Feature module | What it reproduces |
| --- | --- | --- |
| `/` | `features/marketplace` | Category rail, hero carousel (sliding on desktop, coverflow with swipe on mobile), Continue (per-store cart), Trending stores, kinetic category switcher, category store rail, In the spotlight, Discover headline, Curated collections |
| `/categories/[categorySlug]` | `features/discovery` | Title and breadcrumb, glass subcategory pills, editorial tiles, Top rated and New this week shelves, collection tiles, spotlight store, Bestsellers, curation tiles |
| `/stores/[storeSlug]` | `features/stores` | Store-tinted frame, banner with wordmark, rating, and Follow, collection chips and tiles, Sort by, On sale, Price, and In-stock filters, product grid |
| `/products/[productSlug]` | `features/products` | Sticky gallery with thumbnails (swipe strip on mobile), purchase panel, quantity, Add to cart with confirmation, Buy now, Save, Share, More actions, accordions for Highlights, Description, Reviews, and Delivery & Returns, store card, You might also like masonry |
| `/carts` | `features/carts` | One cart per store, quantity changes, per-store checkout |
| `/deals` | `features/discovery` | Discounted products |

The header search works on every page. On a store page it is scoped to that store, with a removable store chip. On mobile, the header is the floating pill bar with a menu drawer and a search sheet, and the cart is the floating button.

## Mock data

| Data | Location |
| --- | --- |
| 145 products, generated from the free dummyjson catalogue (images, descriptions, reviews) | `features/products/mocks/` |
| 12 stores, with colours, wordmark style, and collections | `features/stores/mocks/mockStores.ts` |
| Categories and category edits | `features/discovery/mocks/` |
| Homepage composition | `features/marketplace/mocks/marketplaceHomeMock.ts` |

Components never read the mock files directly. They call the `getMock*`, `listMock*`, `findMock*`, and `queryMock*` functions in each feature's `api/` folder, which stand in for the API. Sorting, filtering, and cart subtotals live there, not in components. Replace those functions with `apiClient` calls when the backend endpoints exist.

The cart is a mock stored in `localStorage` (`features/carts/api/mockCartStore.ts`) and read through `useSyncExternalStore`, so the header badge, the Continue section, and the cart page update together. Saves and follows are local state only.

Product photos come from `cdn.dummyjson.com`, and lifestyle photos from `picsum.photos`. Both are allowed in `next.config.ts`.

## Deliberate differences from shop.com

- **Brand.** Kobbi's emerald accent and Kobbi logo replace Shop's purple and wordmark. Everything else uses Shop's measured values.
- **Typeface.** Shop uses GT Standard, a licensed typeface. Kobbi uses Inter through `next/font` with the same sizes, weights, and tracking.
- **Store logos.** Shop shows each store's logo image. The mocks render the store name as a styled wordmark instead.
- **Not built.** The "Ask" assistant, the "Download the app" prompt and QR code, and the App Store and Google Play badges are left out, because Kobbi has no assistant service and no published app yet. Links to pages that do not exist yet (orders, sign-in, help, legal) show the not-found page.
- **Additions.** A theme toggle (light and dark), escrow notes in the cart and product page, and visible "Sponsored" labels.

## Dynamic routes

The product, store, and category routes prerender every mock slug through `generateStaticParams`. They read `params` inside a `<Suspense>` boundary with a skeleton fallback, which keeps client navigation instant with Cache Components and Partial Prefetching.
