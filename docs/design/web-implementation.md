# Web implementation of the Shop-style storefront

Part of the [Kobbi design guide](design.md). This page explains how `apps/web` reproduces the shop.com storefront, desktop (1280px) and mobile (390px), with mock data.

## How it was measured

Every page was captured from shop.com in a headless browser at 1280 × 800 and on an iPhone 13 profile. The computed styles, positions, and Tailwind class lists of each element, plus shop.com's root CSS variables, were exported and used as the source of truth for sizes, spacing, radii, shadows, colours, and type. The Kobbi pages were then captured at the same sizes and compared side by side, section by section.

## Pages

| Route | Feature module | What it reproduces |
| --- | --- | --- |
| `/` | `features/marketplace` | Category rail, hero carousel (sliding on desktop, coverflow with swipe on mobile), Continue (per-store cart), Trending stores, kinetic category switcher, category store rail, In the spotlight, Discover headline, Curated collections |
| `/categories/[categorySlug]` | `features/discovery` | Title and breadcrumb, glass subcategory pills, editorial tiles, Top rated and New this week shelves, collection tiles, spotlight store, Bestsellers, curation tiles |
| `/stores/[storeSlug]` | `features/stores` | The store's theme template (see below), banner with name, rating, and Follow, collection chips and tiles, Sort by, On sale, Price, and In-stock filters, product grid |
| `/[storeSlug]/[productSlug]` | `features/products` | Sticky gallery with thumbnails (swipe strip on mobile), purchase panel, quantity, Add to cart with confirmation, Buy now, Save, Share, More actions, accordions for Highlights, Description, Reviews, and Delivery & Returns, store card, You might also like masonry |
| `/carts` | `features/carts` | One cart per store, quantity changes, per-store checkout |
| `/deals` | `features/discovery` | Discounted products |
| `/seller/stores/[storeSlug]/appearance` | `features/stores/components/appearance` | Template gallery, accent colour, live preview, save |

The header search works on every page. On a store page it is scoped to that store, with a removable store chip. On mobile, the header is the floating pill bar with a menu drawer and a search sheet, and the cart is the floating button.

## Product URLs

Products live at `/{store-slug}/{product-slug}`, for example `/adire-atelier/black-women-s-gown`. Product slugs are unique within a store. When a store has two products with the same name, the second gets a number: `/abuja-kitchen-co/spoon-2`. Build links with `utils/productPath.ts`.

## Data layer

Pages and components never import mock data. They read through `catalogApi` (`services/catalogApi.ts`), which implements `KobbiCatalogApi` from `@kobbi/api-contracts`:

- **Mock mode (default):** the adapter from `@kobbi/mock-catalog`, which web and mobile share. It holds 145 products generated from the free dummyjson catalogue, 13 stores (one, `lagos-leather-co`, has no products, to show the empty state), categories, and the page builders.
- **API mode:** set `NEXT_PUBLIC_KOBBI_CATALOG_DATA_SOURCE=api` and `NEXT_PUBLIC_KOBBI_API_ORIGIN`. `services/httpCatalogApi.ts` calls the endpoints listed in [api-overview.md](../api/api-overview.md#storefront-read-endpoints-used-by-the-web-and-mobile-apps).

Server pages read through the `'use cache'` loaders in `services/cachedCatalog.ts`. Client components (search suggestions, store filters, cart pricing) use `hooks/useCatalogQuery.ts`. Prerendered paths come from `services/prerenderParameters.ts`.

The cart lines are a mock kept in `localStorage` (`features/carts/api/mockCartStore.ts`). The API prices them (`priceStoreCarts`), so the header badge, the Continue section, and the cart page stay in step. Saves and follows are local state only.

Product photos come from `cdn.dummyjson.com`, and lifestyle photos from `picsum.photos`. Both are allowed in `next.config.ts`.

## Store themes

A store's `appearance` combines a layout template with a colour theme, so a store can look like its brand. Both are defined once in `packages/mock-catalog` (`storeThemes.ts` and `storeColorThemes.ts`) and used by web and mobile.

| Layout template | Look |
| --- | --- |
| Classic | Shop's default: tinted frame, centred wordmark over a fading banner, glass chips |
| Editorial | Cream pages, serif headline, split banner with the image on the right, square corners |
| Bold | Dark canvas, full-bleed banner, oversized uppercase name, bright accent |
| Minimal | White, no banner image, small centred name, underlined Follow, square corners |
| Playful | Pastel page tinted from the colour theme, very round corners, sticker-style name |

There are 20 colour themes, each with the categories it suits. The pinks and purples (Blush, Rosewater, Peony, Lavender, Plum, Coral) suit women's fashion and beauty. The greens (Sage, Forest, Mint, Emerald, Olive) suit home, food, sport, and wellness. The blues (Ocean, Denim, Sky, Midnight) suit menswear, kids, and tech. The warm and neutral themes (Terracotta, Sand, Citrus, Sunflower, Charcoal) suit decor, leather, food, toys, and minimal stores. `resolveStoreThemeColors` turns a template and a colour theme into plain hex colours. Dark templates lighten dark accents so they stay readable, and the text colour on accent buttons is chosen for contrast. The web app (`features/stores/api/storeThemeStyle.ts`) maps these colours to `--store-*` and `--product-card-*` CSS custom properties. The mobile app uses them directly.

Only a store's owner can change its appearance. The editor at `/seller/stores/{store}/appearance` loads through `GET /seller/stores/{store}/appearance`, which returns `401` for signed-out users and `403` for anyone who doesn't manage the store; those show the matching error page. The store page shows its "Customize" link only when that call succeeds. The editor recommends colour themes for the store's main category first, then lists every theme, with a live preview. In mock mode, the signed-in demo seller manages `adire-atelier` and `glow-lagos`, and saved appearances persist in `localStorage`.

## Empty states

`components/ui/EmptyState.tsx` shows a small layered illustration, a title, a message, and an optional action. It is used for an empty cart, a store with no products, store filters with no matches, a category with no products, no deals, a product with no reviews, and search with no matches.

## Mobile web stability

Two causes of the page shaking on phones were fixed:

- The kinetic category switcher slid its product rail in from the right every four seconds, which briefly widened the page. `html`, `body`, and the page body now use `overflow-x: clip`.
- `100dvh` changes as mobile browser toolbars show and hide, which resized the page while scrolling. Every full-height rule now uses `100svh`.

The hero carousel on desktop slides with a transform. A programmatic scroll was also being applied to the hidden-overflow track, which doubled the offset and showed empty (black) space from the second slide on. The scroll now only runs on the mobile swipe track, and every hero image loads eagerly.

## Deliberate differences from shop.com

- **Brand.** Kobbi's emerald accent and Kobbi logo replace Shop's purple and wordmark. Everything else uses Shop's measured values.
- **Typeface.** Shop uses GT Standard, a licensed typeface. Kobbi uses Inter through `next/font` with the same sizes, weights, and tracking.
- **Store logos.** Shop shows each store's logo image. The mocks render the store name as a styled wordmark instead.
- **Not built.** The "Ask" assistant, the "Download the app" prompt and QR code, and the App Store and Google Play badges are left out, because Kobbi has no assistant service and no published app yet. Header and footer links now all lead to real screens (see [Sign-in and account screens](#sign-in-and-account-screens)), except the social links.
- **Additions.** A theme toggle (light and dark), escrow notes in the cart and product page, and visible "Sponsored" labels.

## Sign-in and account screens

### Sign in and create account

`/sign-in`, `/sign-up`, and `/forgot-password` live in the `(authentication)` route group, which has its own layout (a Kobbi logo linking home) instead of the marketplace header and footer. They mirror shop.com's sign-in page:

- **Desktop (1024px and wider):** a split layout. The left half is a tall rounded media panel (radius 28px, 8px from the viewport edge) with a drifting collage of product cut-outs over the brand gradient and a pause/play button in the bottom-right corner, without escrow badges or promotional captions. The motion is CSS only, starts paused when the visitor prefers reduced motion, and the button toggles it. The right half is a centred 344px column.
- **Mobile:** the form column only, with generous top spacing.
- **Form:** a heavy title, a muted "Or create an account" link, 52px pill inputs with a 1px border, a full-width brand "Continue" button with a spinner while busy, the legal note with Terms and Privacy Policy links, and a language link at the bottom.

Sign in is three steps: email, then password (with "Change" to go back and "Forgot password?"), then a six-digit authenticator code when the account needs one. Create account asks for name, email, password, and confirmation. Registration does not sign the user in, so success shows a confirmation with a link to sign in. Forgot password always shows the same "check your email" message.

Code lives in `features/authentication` (`components`, `hooks/useSignInFlow.ts`, `hooks/useSignUpFlow.ts`, `schemas/authenticationFormValidation.ts`, `api/describeAuthenticationFailure.ts`), and API calls in `services/authenticationApi.ts`:

| Concern | Behaviour |
| --- | --- |
| CSRF | Before each state-changing request, `GET {API origin}/sanctum/csrf-cookie` with credentials, then send the `XSRF-TOKEN` cookie value as `X-XSRF-TOKEN`. The origin comes from `config/apiOriginConfiguration.ts`. Requests go through `services/apiClient.ts` |
| Turnstile | When `NEXT_PUBLIC_TURNSTILE_SITE_KEY` is set (`config/turnstileConfiguration.ts`), the official script is loaded and the widget is rendered explicitly on the password, code, and registration steps. Its token is sent as `turnstileToken` and the widget is reset after every attempt, because tokens are single use. Without a key no widget renders and the API rejects the request, as it fails closed |
| Authenticator codes | A `422` with a `code` validation error, when no code was sent, moves to the code step. A `code` error after a code was sent is shown on the field |
| Errors | Laravel validation errors map to the matching field. `EMAIL_ADDRESS_ALREADY_REGISTERED`, `419`, `429`, `503`, and network failures get plain-language messages |
| Redirect | Sign-in and sign-up are guest-only. While checking the session, forms stay hidden; signed-in visitors are redirected with history replacement. After sign-in, a same-site `next` path is followed, except authentication pages; otherwise the account's dashboard opens. Sign-out makes the forms available again. Session-read failures show a retry action instead of treating the visitor as signed out |

The guest-page guard uses the shared reactive session store, which resets its
snapshot when its last subscriber leaves so stale sessions cannot trigger
redirects after logout. This is a browser navigation guard, not API authorization;
the backend still validates sessions and permissions.

Client-side checks (email format, 12-character minimum and 72-byte maximum for new passwords, matching confirmation, six-digit code) are for usability only. The API validates everything again.

### Buyer and information screens

| Route | Feature module | Content |
| --- | --- | --- |
| `/orders` | `features/orders` | Signed-out prompt, "No orders yet" empty state when signed in, and the escrow timeline (`EscrowTimeline`, shared with the information pages) |
| `/account`, `/account/devices` | `features/account` | Signed-out prompt, Profile (from `GET /users/me`), Addresses, Security, Saved items, and Orders sections, and sign out. The devices page lists and revokes sessions and app tokens through `/auth/devices` |
| `/saved` | `features/account` | Saved-items empty state |
| `/help` | `features/information` | Searchable FAQ grouped by topic, with topic chips, `<details>` accordions, and an empty state when nothing matches |
| `/about`, `/about/trust`, `/about/escrow` | `features/information` | Marketing pages. The escrow page shows the six-step timeline: paid, held in escrow, shipped, delivered, buyer confirms, released to seller |
| `/seller`, `/seller/fees`, `/seller/advertising` | `features/information` | Sell-on-Kobbi landing page, fee types with clearly labelled illustrative examples (no real rates), and how labelled sponsored placements work |
| `/legal/terms`, `/legal/privacy`, `/legal/privacy-choices` | `features/information` | Readable legal layout with a sticky table of contents. The text is marked as draft content to be replaced by legal counsel |
| `/language` | `features/information` | English (Nigeria) selected. Other languages are marked "Coming soon" |

The account and orders pages decide signed-in or signed-out state only from `GET /users/me`. When the API is unreachable or not configured, they show the signed-out state.

## Footer

The footer takes its layout from [Lantern](https://www.footer.design/sites/lantern) on footer.design: a brand-colour gradient panel (Kobbi emerald, deeper in dark mode), a headline with an "Open a store" button, small-caps link columns, the full-width Kobbi wordmark, which rises into view when the footer scrolls in, and a centred copyright line. On mobile, the columns become a two-column grid under a divider. Code: `components/layouts/MarketplaceFooter.tsx` and `FooterWordmark.tsx`.

## Error pages

Error pages combine two designs from [404s.design](https://404s.design/):

- [Crystal Quest](https://404s.design/sites/crystal-quest): the giant status code in the brand colour, a drifting dotted halftone field, and an eyebrow, headline, message, and two actions in the lower left.
- [CloudX](https://404s.design/sites/cloudx): "There's not much to see here. But you can enjoy the scenery." above a gently drifting, fanned row of product tiles, and a "Take me home." link. It appears on 4xx pages where browsing is a useful next step.

Every status has its own copy and actions in `components/errors/errorCatalog.ts`: 400, 401, 403, 404, 408, 409, 410, 422, 429, 500, 502, 503, 504, and offline.

| File | When it shows |
| --- | --- |
| `app/not-found.tsx` | Unknown URLs and `notFound()` (404) |
| `app/unauthorized.tsx` | `unauthorized()` (401) |
| `app/forbidden.tsx` | `forbidden()` (403) |
| `app/(marketplace)/error.tsx`, `app/(buyer)/error.tsx` | Errors thrown in a page. The header and footer stay. A `KobbiApiRequestError` shows the design for its HTTP status, no connection shows the offline design, and anything else shows 500 with the error reference |
| `app/error.tsx` | Errors in a layout, with a minimal Kobbi brand bar |
| `app/global-error.tsx` | Errors in the root layout |
| `/errors/[errorKind]` | Review route for every design, for example `/errors/503`. It is excluded from search indexing |

`forbidden()` and `unauthorized()` need `experimental.authInterrupts`, which is enabled in `next.config.ts`.

## Dynamic routes

The product, store, and category routes prerender every mock slug through `generateStaticParams`. They read `params` inside a `<Suspense>` boundary with a skeleton fallback, which keeps client navigation instant with Cache Components and Partial Prefetching.
