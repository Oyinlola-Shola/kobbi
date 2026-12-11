# Shop reference: deals, motion, responsive behaviour, and states

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 11. Deals and promotional states

Deals need a dedicated visual language, but should not overwhelm the rest of the marketplace.

A deal item may show:

- Original price.
- Current price.
- Discount percentage or amount.
- Offer eligibility details.
- Expiry or availability only when the data is real and current.

Rules:

- Use one consistent discount color.
- Do not use red for every sale label if red also means errors.
- Do not create fake countdown timers.
- Make discount terms available before checkout.
- Distinguish merchant-specific discounts from marketplace-wide offers.
- Keep sponsored deals labelled as sponsored.

---

## 12. Interaction and motion

Motion should make the interface feel responsive and polished, not animated for its own sake.

### 12.1 Motion tokens

```css
:root {
  --motion-fast: 120ms;
  --motion-standard: 180ms;
  --motion-emphasis: 260ms;
  --ease-standard: cubic-bezier(0.2, 0, 0, 1);
  --ease-enter: cubic-bezier(0, 0, 0.2, 1);
  --ease-exit: cubic-bezier(0.4, 0, 1, 1);
}
```

### 12.2 Recommended motion

- Buttons: subtle color and elevation transition.
- Product cards: slight image zoom or alternate image on hover where a suitable second image exists.
- Store cards: minimal elevation change on hover.
- Search: smooth dropdown entry and exit.
- Filter drawer: short slide transition.
- Save action: small icon state transition.
- Product gallery: smooth image transition without forced autoplay.
- Carousels: direct manipulation, no excessive spring overshoot.

### 12.3 Reduced motion

Respect `prefers-reduced-motion`. Disable nonessential transitions and autoplaying motion. Provide pause controls for any auto-advancing carousel.

---

## 13. Responsive behavior

### 13.1 Breakpoints

Recommended breakpoints (adjust to the actual content and grid behavior):

```css
/* Small mobile: default */
/* Large mobile */
@media (min-width: 480px) { }
/* Tablet */
@media (min-width: 768px) { }
/* Desktop */
@media (min-width: 1024px) { }
/* Wide desktop */
@media (min-width: 1440px) { }
```

### 13.2 Product grid columns

| Viewport | Suggested columns |
|---|---:|
| Small mobile | 2 |
| Large mobile | 2 |
| Tablet | 3 |
| Desktop | 4 |
| Wide desktop | 4–5 |

Keep the card media large enough for product recognition. If the card becomes too narrow, reduce columns instead of shrinking the image until it is useless.

### 13.3 Store cards on mobile

- Use a horizontal rail or a single-column stacked card.
- Keep cover, logo, and product previews grouped.
- Avoid rendering the full desktop store card at half its width if it causes unreadable ratings and tiny product previews.
- Consider a compact store identity row with two product previews below.

### 13.4 Mobile product detail page

- Gallery first.
- Product identity and price immediately below.
- Variants and delivery details in a clear order.
- Consider a sticky bottom purchase bar after the main CTA has scrolled out of view.
- Do not let the sticky bar cover variant choices, error messages, or accessibility controls.

---

## 14. Empty, loading, and error states

### 14.1 Loading

Use skeletons that reflect final content geometry:

- Product image skeleton with the final image ratio.
- Short text lines for title and merchant.
- Price skeleton.
- Store cover skeleton with the final cover ratio.

Do not use a single spinner for a full content feed unless the wait is brief and unavoidable.

### 14.2 Empty states

Examples:

- No saved items: explain that saved products will appear here and provide a route back to Explore.
- No followed stores: suggest discovering merchants.
- No products in collection: explain the collection is empty and offer other collections.
- No search results: preserve the query and suggest nearby terms or categories.

Empty states should offer one useful next action. Avoid decorative illustrations that push the action far below the fold.

### 14.3 Errors

- Show errors near the action or content that failed.
- Do not erase the user's search, selected filters, or variant choice after a recoverable error.
- Provide retry where appropriate.
- Distinguish network failure, unavailable product, invalid option, and payment failure.
- Never imply an order was placed before the server confirms it.

---

