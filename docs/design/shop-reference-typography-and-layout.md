# Shop reference: typography, spacing, and layout

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

### 4.3 Typography

Use **Inter** as a dependable implementation default, or use the product's approved brand typeface if one exists. The reference has a clean contemporary sans-serif character. Do not combine multiple expressive typefaces in the core interface.

```css
:root {
  --font-sans: Inter, ui-sans-serif, system-ui, -apple-system,
    BlinkMacSystemFont, "Segoe UI", sans-serif;

  --text-xs: 0.75rem;    /* 12px */
  --text-sm: 0.875rem;   /* 14px */
  --text-md: 1rem;       /* 16px */
  --text-lg: 1.125rem;   /* 18px */
  --text-xl: 1.25rem;    /* 20px */
  --text-2xl: 1.5rem;    /* 24px */
  --text-3xl: 1.875rem;  /* 30px */
  --text-4xl: 2.5rem;    /* 40px */
  --text-5xl: 3.25rem;   /* 52px */
}
```

#### Type hierarchy

| Role | Desktop size | Weight | Line height | Usage |
|---|---:|---:|---:|---|
| Kinetic display | 96–128px | 800 | 0.95–1.0 | Category switcher words, "Discover something you love" |
| Display | 56–64px | 700–800 | 1.0–1.05 | Hero headlines and curation tile titles |
| Page heading | 32–40px | 600–700 | 1.1–1.2 | Category/store page title |
| Section heading | 24–30px | 600–650 | 1.2 | Product rails and editorial sections |
| Card title | 14–16px | 500–600 | 1.3–1.4 | Product and collection names |
| Body | 14–16px | 400 | 1.45–1.6 | Description and supporting copy |
| Metadata | 12–13px | 400–500 | 1.35–1.45 | Merchant, rating, review count |
| Eyebrow | 11–12px | 600 | 1.2 | Small section/category labels |

Use sentence case. Avoid uppercase headings everywhere. Reserve uppercase for short labels or merchant-provided brand artwork.

#### Typography behavior

- Product titles: maximum two lines in listing cards.
- Merchant names: one line where possible.
- Prices: use tabular numerals for stable alignment.
- Campaign headlines: short, direct, and image-aware.
- Supporting copy: do not exceed two or three lines in cards.
- Do not use font size alone to create hierarchy. Combine size, weight, spacing, and color.

### 4.4 Spacing scale

Use a consistent 4px base grid.

| Token | Value | Typical use |
|---|---:|---|
| `space-1` | 4px | Icon-to-label gap |
| `space-2` | 8px | Compact metadata gap |
| `space-3` | 12px | Card content gap |
| `space-4` | 16px | Standard internal spacing |
| `space-5` | 20px | Compact section spacing |
| `space-6` | 24px | Standard section padding |
| `space-8` | 32px | Large component separation |
| `space-10` | 40px | Section separation |
| `space-12` | 48px | Large editorial separation |
| `space-16` | 64px | Homepage section rhythm |
| `space-20` | 80px | Large hero separation |

### 4.5 Radius scale

```css
:root {
  --radius-xs: 6px;
  --radius-sm: 10px;
  --radius-md: 14px;
  --radius-lg: 18px;
  --radius-xl: 24px;
  --radius-2xl: 30px;
  --radius-pill: 999px;
}
```

Shop uses large radii for image-led surfaces (about 24px for hero slides, about 28px for store and collection cards, about 16px for product images) and a **pill shape for every button**: Sign in, Shop now, Add to cart, Buy now, Save, Share, Continue to checkout, search, chips, and quantity steppers. Icon buttons are full circles.

### 4.6 Elevation and shadows

```css
:root {
  --shadow-soft: 0 2px 12px rgba(0, 0, 0, 0.045);
  --shadow-card-hover: 0 8px 26px rgba(0, 0, 0, 0.075);
  --shadow-popover: 0 12px 34px rgba(0, 0, 0, 0.12);
  --shadow-modal: 0 24px 80px rgba(0, 0, 0, 0.2);
}
```

Default cards should not all float. Use a neutral background and spacing first. Add shadow only for hover, floating layers, and focused overlays.

### 4.7 Layout dimensions

| Token | Recommended value |
|---|---:|
| Maximum content width | 1440px |
| Wide desktop page gutter | 40px |
| Standard desktop gutter | 32px |
| Tablet gutter | 24px |
| Mobile gutter | 16px |
| Desktop header height | 72–84px |
| Compact/mobile header height | 60–68px |
| Section vertical gap | 48–72px |
| Product grid gap | 16–24px |
| Store-card gap | 20–28px |

Use `max-width` plus auto margins for the main content container. On wide displays, do not stretch the product grid indefinitely. Keep product image sizes useful and let the outer whitespace breathe.

---

