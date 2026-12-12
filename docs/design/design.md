# Kobbi design guide

This guide sets the visual and interaction direction for the Kobbi web app (`apps/web`) and, where it applies, the mobile app (`apps/mobile`). It comes from a UX review of Shop (shop.com, Shopify's multi-store marketplace), which has the same shape as Kobbi: many independent stores, one buyer account, and per-store carts.

Shop is a reference, not a template. Copy its patterns, not its branding, imagery, or copy. Where Kobbi's rules differ (escrow, single-store checkout, sponsored labels), Kobbi's rules win.

All prices, discounts, stock, ratings, checkout eligibility, and sponsored flags come from the API. The screens below only display backend decisions (see [frontend-architecture.md](../architecture/frontend-architecture.md)).

## Detailed specification

| Part | Document |
| --- | --- |
| Intent and what shop.com actually shows | [shop-reference-overview.md](shop-reference-overview.md) |
| Surfaces, glass, and colour tokens | [shop-reference-surfaces-and-colour.md](shop-reference-surfaces-and-colour.md) |
| Typography, spacing, radius, and layout | [shop-reference-typography-and-layout.md](shop-reference-typography-and-layout.md) |
| Information architecture and routes | [shop-reference-information-architecture.md](shop-reference-information-architecture.md) |
| Homepage: order, category rail, hero, Continue | [shop-reference-homepage.md](shop-reference-homepage.md) |
| Homepage: stores, category switcher, spotlight, collections | [shop-reference-homepage-discovery.md](shop-reference-homepage-discovery.md) |
| Store cards and store pages | [shop-reference-store-presentation.md](shop-reference-store-presentation.md) |
| Product cards, category pages, and product pages | [shop-reference-products.md](shop-reference-products.md) |
| Deals, motion, responsive behaviour, and states | [shop-reference-motion-and-states.md](shop-reference-motion-and-states.md) |
| Accessibility, content, and components | [shop-reference-accessibility-and-components.md](shop-reference-accessibility-and-components.md) |
| Data model and implementation | [shop-reference-data-and-implementation.md](shop-reference-data-and-implementation.md) |
| Checklist, scope, and sources | [shop-reference-checklist.md](shop-reference-checklist.md) |

See [web-implementation.md](web-implementation.md) for how the replica is built, where its mock data lives, and how it was measured against shop.com.

## What Shop gets right

| Pattern | What Shop does | Why it matters for Kobbi |
| --- | --- | --- |
| Search first | A large, pill-shaped search field sits in the center of the header on every page, labelled "Search products and stores", with rotating placeholder hints | Kobbi's value is discovery across many stores, so search must be the main entry point |
| Category rail | A horizontal, scrollable row of round category thumbnails with labels sits directly under the header | It is quick to scan, works on touch, and needs no mega-menu |
| Store as a first-class object | The store name, logo, rating, and review count appear above every product title, in every product card, and at the top of every cart group | Buyers on Kobbi buy from a specific store, and escrow and receipts are per store |
| Store-scoped search | On a store page, the search field gets a removable store chip ("Search this store"), with a one-click switch back to searching everywhere | It keeps one search component and makes the scope obvious |
| Carts grouped by store | The cart lists each store separately, each with its own subtotal and "Continue to checkout" button | This matches Kobbi's rule that a checkout contains products from only one store |
| Calm product page | Gallery on the left. On the right: store, title, rating, a social-proof badge, price, quantity stepper, two stacked primary actions, then Save and Share | A clear hierarchy that leads to one decision |
| Collapsible detail sections | Highlights, Description, Reviews, and Delivery & Returns are accordions under the buy box | Long content does not push the actions off screen |
| Curated shelves | Category pages use themed editorial tiles, then paired shelves ("Top rated", "New this week") with horizontal scroll | Several ranked lists without a busy grid |
| Optimistic feedback | "Add to cart" turns into "Added to cart" with a check icon, and the header cart badge updates | Instant confirmation without a modal |
| Skeleton loading | Grey card placeholders that match the final layout while data loads | Avoids layout shift and feels fast |

## Where Kobbi must differ

- **Escrow and receipt confirmation.** Shop has no escrow step. Kobbi orders need a visible status timeline (paid, held in escrow, shipped, delivered, receipt confirmed, released to seller), and a clear "Confirm receipt" action for the buyer. Explain in plain words that the seller is paid only after confirmation.
- **No "Buy now" across stores.** "Buy now" starts a checkout for that one store only. A cart never offers a combined checkout across stores.
- **Sponsored items.** Every sponsored card or shelf shows a visible "Sponsored" label, driven by the API's `isSponsored` field. Shop's carousels mix promoted content without a clear label. Kobbi must not do that.
- **Money display.** Format `{ amountMinor, currency }` from the API with `Intl.NumberFormat`, and never compute totals or discounts in the client. Show strikethrough "was" prices only when the API sends them.
- **Social-proof badges** (for example "300+ bought in past month") show only when the API provides the value. Never estimate them on the client.
- **Seller wallet.** Seller screens show locked and withdrawable balances as separate, labelled figures. The withdraw action applies only to the withdrawable amount the API reports.

## Screen blueprints

### Header (all marketplace pages)

Left to right: Kobbi logo, `Explore` and `Deals` links, a centered search pill, an orders (tracking) icon, a cart icon with a count badge, then `Sign in` or the account menu. On mobile web, the search moves to its own row below the logo, and the link group moves into the menu.

### Home (`app/(marketplace)/page.tsx`)

1. Category rail.
2. Hero carousel of large rounded image cards with a headline, one line of supporting text, one primary button, and dot pagination. Content comes from campaigns.
3. Shelves from the discovery API: ranked, trending, recommended, recently viewed, deals, and sponsored (labelled).
4. Footer: about, help, "Sell on Kobbi", legal, and app download links.

### Category page (`app/(marketplace)/categories`)

A centered title, breadcrumb, a subcategory chip rail with a scroll arrow, three editorial tiles, then paired shelves with a header arrow linking to the full list, and finally a filterable grid.

### Product card (`components/products`)

A rounded square image on a light neutral background, a discount badge in the top-left corner (`33% off`), and a save (heart) button. Below the image: the store name (small, muted), the product title (one line, ellipsis), stars with a compact count (`4.5k`), and the price with an optional strikethrough original price. The whole card is one link, and the save button is a separate control with its own label.

### Product page (`app/(marketplace)/products`)

- Left: a vertical thumbnail strip next to the main image, with previous and next controls.
- Right: a store row (logo, name, rating, menu), the title, a star rating link to reviews, an optional badge, the price, variant pickers, a quantity stepper, `Add to cart` (primary brand color), `Buy now` (high-contrast dark), then `Save` and `Share` side by side.
- Accordions: Highlights, Description (with "Read more"), Reviews (with a media strip), Delivery & Returns (store policies).
- A store card with a `Follow` button, then "You might also like" and category shelves.

### Store page (`app/(marketplace)/stores`)

A full-width banner using the store's brand image, with the logo, rating, and `Follow` centered on it. Below: a collection chip rail with a menu button, collection tiles, and a product grid with a toolbar (`Filters`, `Sort by`, `On sale`, `Price`, `In stock` toggles). The header search switches to store scope with a removable chip.

### Cart (`app/(buyer)` carts)

One card per store. Each card has a store header (logo, name, rating, a menu with "Remove store cart"), line items (image, title, price, a quantity stepper with a remove icon when the quantity is 1, "Save for later"), the store subtotal, and `Continue to checkout` for that store. Signed-out buyers see a short prompt to sign in for delivery estimates and checkout.

### Orders (`app/(buyer)` orders)

A list grouped by store with a status pill. The detail view shows the escrow timeline, the tracking information, and `Confirm receipt` when the API allows it.

## Logo

The Kobbi wordmark follows the same construction as Shop's logo: a heavy, lowercase, rounded geometric wordmark in the brand colour. It is drawn from strokes with rounded caps, and the "o" is an open ring with a gap at the top-right, which echoes Shop's stylised "o". The component is `apps/web/src/components/ui/KobbiLogo.tsx`. It uses `currentColor`, so the header renders it in the accent colour and the footer renders it in the text colour, in both themes.

## Light and dark mode

- Colour tokens in `apps/web/src/styles/globals.css` use CSS `light-dark()`, so each token is defined once for both themes.
- With no saved preference, the theme follows the operating system (`color-scheme: light dark`).
- The header's theme toggle sets `data-theme="light"` or `data-theme="dark"` on `<html>` and stores the choice in `localStorage` (`kobbi-color-theme`). An inline script in the root layout applies the saved theme before the first paint, so there is no flash.
- Product images keep a light media surface (`--color-media`) in both themes, because product photos have white backgrounds. Floating product cutouts use `multiply` blending in light mode, and a light rounded backdrop in dark mode.
- The accent brightens in dark mode (`#2fbf91`), and text on accent buttons switches to `--color-accent-contrast`.

## Visual language

| Token | Direction |
| --- | --- |
| Brand color | Kobbi emerald `#0b8a6b`, used for primary actions, the filled cart button, and focus rings. Do not reuse Shop's purple |
| Secondary action | Near-black button (`Buy now`) for strong contrast next to the brand button |
| Surfaces | Off-white page background (`#fafafa` range), white cards, light grey image wells |
| Radius | Large and consistent: about 24px for hero and section cards, 16px for product images, fully rounded for pills, chips, and buttons |
| Elevation | Mostly flat. Use a soft border or very light shadow, plus a subtle glow on the primary button |
| Typography | One geometric sans-serif typeface. Heavy weight for hero headlines, semibold for section titles, regular weight for body text. Prices use tabular figures |
| Density | Generous white space between sections and tight spacing inside cards |
| Iconography | Simple outline icons inside round, neutral icon buttons |
| Imagery | Product cut-outs on neutral backgrounds in grids. Lifestyle photography only in heroes and editorial tiles |

These are CSS custom properties in `apps/web/src/styles/globals.css`, copied from the values shop.com exposes (`--shadow-s`, `--shadow-m`, `--radius-20`, `--color-border-image`, and so on), each with a `light-dark()` dark value. Mirror the same values in a theme module for mobile.

## Interaction and accessibility

- Horizontal shelves scroll with touch and the trackpad, and also have visible previous and next buttons with labels ("Go to the next item"). Hide a button when there is nothing more to scroll in its direction.
- Every icon-only button has a label: save, cart, orders, menu, and quantity controls.
- Carousels have pagination with labelled buttons ("Go to slide 2") and do not auto-advance while focused or hovered. Respect `prefers-reduced-motion`.
- Meet WCAG 2.2 AA contrast, including white text on hero images (use a gradient scrim behind it).
- Use skeleton loaders that match the final layout. Do not use spinners for page sections.
- Confirm cart changes inline and with a polite live-region announcement.
- Touch targets are at least 44 by 44 px on mobile web and in the React Native app.

## Not adopted

- The AI "Ask" chat in the search bar and "Summarized with AI" highlights are out of scope until the backend has such a service.
- Shop's per-letter animated headings produce noisy accessibility trees. Kobbi animates whole headings or does not animate them.
