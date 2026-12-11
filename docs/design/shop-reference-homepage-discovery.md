# Shop reference: homepage discovery sections

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026. This continues [shop-reference-homepage.md](shop-reference-homepage.md).

## 6.6 Trending stores

```text
TrendingStoresSection
├── Title "Trending stores"
└── HorizontalRail (previous / next buttons, previous hidden at the start)
    └── StoreCard × n
        ├── Cover (full-bleed photograph, dark tint)
        ├── Store wordmark logo (white, centred)
        ├── Rating "4.6 ★ (24.4k)" (white, centred, small)
        └── PreviewRow (bottom band in a colour that matches the cover)
            └── StoreProductPreview × 2
                ├── Square image in a white frame, radius about 16px
                ├── Price pill (top-left, dark translucent, white text)
                └── Save button (bottom-right, frosted circle, shown on hover or focus)
```

Measurements observed on desktop: the card is about 330 × 500px with a radius of about 28px, a 8px gap between cards, about 150px square previews, and an 8px inset from the card edge.

Behaviour:

- The whole card links to the store. Each preview links to its product. The save button sits on top as a separate control and never navigates.
- The rail scrolls with the trackpad, touch, or arrow buttons. A button scrolls by about one viewport width with smooth scrolling. Hide a button when there is nothing more to scroll in its direction.
- On hover, the cover image scales up slightly (about 1.03) over 300ms.
- The rating appears only when the API has one. A store with no rating shows only its logo.
- There is no Follow button on these cards. Following happens on the store page.

## 6.7 Trending product categories

```text
CategoryProductSwitcher
├── Tablist "Trending product categories" (kinetic word track)
│   ├── Tab (pale grey word, about 96px heavy display type)
│   ├── Tab [selected] (black word, centred)
│   │   └── Floating product cutout over the word (gentle bob animation)
│   └── Edge fades on both sides
├── Live status (announces the selected category)
└── Tabpanel
    └── HorizontalRail
        └── ProductCard × n (store, title, stars + count, price, compare-at price)
```

Behaviour:

- The selected tab advances automatically every 4 seconds and loops back to the first category after the last.
- The word track slides so that the selected word is centred, with a short (about 500ms) eased translation.
- Clicking a word selects it. Left and right arrow keys move between tabs, and Home and End jump to the first and last tab (the WAI-ARIA tabs pattern with automatic activation).
- Auto-advance pauses while the section is hovered or focused, and is disabled under `prefers-reduced-motion`.
- When the category changes, the product rail crossfades and scrolls back to the start.
- Product cards: square image, radius about 16px, light border; store name (13px, muted); title on one line with an ellipsis (14px, semibold); five stars and a count; price followed by a struck-through compare-at price.

## 6.8 Category store rail

A link heading (for example **Home ›**) that opens the category page, followed by a rail of `StoreCard`s from that category. These cards are identical to Trending stores, except **the previews have no price pills**.

## 6.9 In the spotlight

```text
SpotlightSection
├── Title "In the spotlight"
└── HorizontalRail of bento groups
    └── SpotlightGroup (4 columns × 2 rows)
        ├── CurationTile (2 × 2-ish: image, gradient, big white title, round arrow button)
        ├── SpotlightProductTile small × 4
        └── SpotlightProductTile large × 1 (2 × 2)
```

- Product tiles show a price pill, or a red discount pill such as "30% off" when the API provides a discount.
- On hover, a product tile shows its store name and title on a bottom gradient, plus the save button.
- A curation tile links to the curation page. Its arrow button is decorative and sits inside the link.

## 6.10 Discover something you love

A centred headline in very large, heavy, black type (about 120px on desktop, wrapping onto two lines). Three or four small product cutouts sit between and over the words. They float in with a staggered scale-and-fade the first time the headline enters the viewport, then bob gently. Under `prefers-reduced-motion`, they appear without movement.

## 6.11 Curated collections

```text
CuratedCollectionsCarousel (region "Curated collections")
└── HorizontalRail with scroll snap
    └── CollectionCard × 12 (group "n / 12")
        ├── Full-bleed portrait image (about 330 × 500px, radius about 28px)
        ├── Fanned stack of 3 product thumbnails (top-left, rotated -8°, 0°, 8°)
        └── Bottom gradient with title (24px semibold, white) and one-line description
```

On hover, the thumbnail fan spreads wider and the image scales up slightly.

## 6.12 Footer

Kobbi version: logo, tagline, four link columns (Learn more, Sell on Kobbi, Social, Legal), app badges, then a bottom row with the copyright and Language. Shop's QR code points to its app. Kobbi shows one only when a real app link exists.
