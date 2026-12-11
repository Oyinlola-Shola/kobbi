# Shop reference: homepage specification

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 6. Homepage specification

### 6.1 Homepage section order

The order observed on shop.com:

1. Global header (fixed).
2. Category rail (fixed under the header), campaign links first.
3. Hero carousel (three slides; the last is the platform introduction).
4. **Continue**: per-store cart resume (only when a cart has items).
5. **Trending stores**: store card rail.
6. **Trending product categories**: kinetic category tabs with a cross-store product rail.
7. **Category store rail** (for example **Home ›**).
8. **In the spotlight**: bento grid of curation tiles and products.
9. **Discover something you love**: large animated headline.
10. **Curated collections**: looping portrait carousel.
11. Footer.

Signed-in status and seasonal campaigns can change which sections appear. Sections 5–11 load lazily as the buyer scrolls, and show skeletons that match the final layout.

### 6.2 Category rail

**Purpose:** Get a buyer into a shopping area with one glance and one click.

```text
CategoryRail (fixed under the header, full width, bottom border)
├── CampaignLink (accent text colour, for example Holiday Sale)
├── CategoryLink
│   ├── Round thumbnail (about 32px)
│   └── Label beside the thumbnail (about 16px, medium weight)
└── Right-edge fade
```

Rules:

- One horizontal row on every screen size. It scrolls sideways, with no wrapping and no visible scrollbar.
- Keep thumbnails the same size. Use a product cutout on a neutral circle.
- Campaign links may use an accent text colour. Permanent categories use the default text colour.
- Each link's tap target must be at least 44px tall.
- Mark the current category with a subtle background pill.

### 6.3 Hero carousel

Hero slides are editorial banners, not product cards.

```text
HeroCarousel
├── Slide (image, radius about 24px, about 16:7 on desktop)
│   ├── Bottom-left gradient scrim
│   ├── Headline (very large, heavy, white)
│   └── Supporting line
├── Primary CTA (pill button, brand colour, for example "Shop now")
├── Dot pagination (the active dot is wider)
└── Pause / play button
```

Rules:

- Auto-advance every 6 seconds, and pause while the carousel is hovered or focused.
- Show a visible Pause / play control (WCAG 2.2.2). Under `prefers-reduced-motion`, do not auto-advance.
- Each slide has one CTA. The destination changes with the slide.
- Crossfade between slides, and give the incoming image a slight scale-down.
- Use the last slide to introduce the marketplace (Shop uses "Shop is all about you"). Do not add a separate introduction panel.
- On mobile, use a taller crop and place the text in a safe zone.

### 6.4 Continue section

Shown only when the buyer has at least one non-empty store cart.

```text
ContinueSection
├── Title "Continue"
└── Rail
    ├── StoreCartCard (one per store)
    │   ├── Store logo + name
    │   ├── Subtotal (from the API)
    │   ├── Stacked item thumbnails + count badge
    │   └── "Continue to checkout" (full-width neutral pill)
    └── CartProductTile (square image + price pill) × items
```

This matches Kobbi's single-store checkout: each card continues to checkout for **that store only**.

### 6.5 Homepage product rails

Every rail should have a reason to exist. Examples:

- Trending stores.
- Popular in Beauty.
- Just dropped.
- Gift ideas.
- Recommended for you.
- Recently viewed.
- Deals from followed stores.

Each rail requires:

- A clear section title.
- Optional subtitle.
- A meaningful view-all link if there is a destination.
- A consistent product-card pattern.
- Horizontal scrolling or a responsive grid.

Do not show a rail title such as "Recommended for you" when the items are not personalized. Use an honest title such as "Popular right now" when the ordering is broad or popularity-based.

The remaining homepage sections are specified in [shop-reference-homepage-discovery.md](shop-reference-homepage-discovery.md).
