# Shop reference: product cards, category pages, and product pages

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 8. Product card system

### 8.1 Standard product card anatomy

```text
ProductCard
├── ProductMedia
│   ├── Primary image
│   ├── Optional secondary image on hover
│   ├── Discount / product badge
│   └── Save button
└── ProductMeta
    ├── Merchant name
    ├── Product title
    ├── Rating / review count (if available)
    └── Price block
        ├── Current price
        ├── Previous price (if discounted)
        └── Discount amount (optional)
```

### 8.2 Product images

Product imagery should occupy the most visual area of the card.

Rules:

- Maintain consistent card media proportions within the same grid.
- Use `object-fit: contain` for clean isolated product photography.
- Use `object-fit: cover` for lifestyle photography.
- Preserve a neutral background where the product image itself is not enough.
- Never crop important product details, labels, faces, or product variants.
- Avoid placing large text over product images.
- Load an appropriately sized responsive image, not the largest original image for every card.

Suggested aspect ratios:

- General products: 1:1.
- Fashion and footwear: 4:5.
- Editorial cards: 4:5 or 3:4.
- Wide home/lifestyle products: 4:3.

The aspect ratio can vary by category, but keep items in a single rail consistent where possible.

### 8.3 Save button

Place the save (heart) button over the image in the **bottom-right** corner, as Shop does. Use a frosted round button that appears on hover or keyboard focus on pointer devices, and is always visible on touch devices.

States:

- Default: subtle surface with clear heart/bookmark icon.
- Hover: stronger surface contrast.
- Saved: filled icon and accessible label "Remove from saved items".
- Loading: avoid duplicate actions during the request.
- Error: preserve the prior state and communicate failure without a blocking alert.

The save action must not trigger product navigation. Use a separate button layered over the image link.

### 8.4 Price presentation

- Current price is the primary price.
- Previous price is smaller, muted, and struck through.
- A discount badge is optional; do not repeat the exact same discount information in three places.
- Currency must be explicit and localized.
- Avoid combining prices from different currency contexts without a clear selected region.
- Keep prices on one line where possible.

### 8.5 Merchant label

In a multi-store product feed, the merchant is an essential field. Display it before the product title or as a small metadata row. Do not bury it below the fold.

### 8.6 Product card variants

| Variant | Use | Difference |
|---|---|---|
| Standard | Cross-store category grids | Merchant, title, rating, price |
| Compact | Store product preview rail | Image, price, optional short title |
| Editorial | Curated product stories | Larger media, optional copy |
| Deal | Sale-specific rail | Discount badge and previous price |
| Recently viewed | History rail | Compact, neutral, no unnecessary badge |
| Sponsored | Paid placement | Must be explicitly labelled as sponsored |

Do not let a sponsored card imitate an organic recommendation without disclosure.

---

## 9. Category landing pages

Category pages should feel like focused discovery hubs, not simple database result pages.

Recommended structure:

```text
CategoryPage
├── Breadcrumbs / category context
├── CategoryHero
│   ├── Category title
│   ├── Short description
│   └── Optional campaign image
├── SubcategoryRail
├── FeaturedCuration
├── FeaturedStores
├── PopularProducts
├── ProductGrid
│   ├── Filter toolbar
│   ├── Sort menu
│   └── Product cards
└── Related categories / footer
```

Rules:

- The category title must identify the shopping context immediately.
- Subcategories should be discoverable without taking over the page.
- Use curated edits to make broad categories easier to shop.
- Filters should reflect the actual product attributes in the category.
- Preserve cross-store discovery unless the user explicitly enters a merchant page.

---

## 10. Product detail page specification

The product page was inspected on the live site (for example `/products/<id>/<handle>?variantId=<id>`).

### 10.1 Product page layout

Observed desktop layout (no breadcrumbs):

```text
ProductDetailPage
├── ProductLayout (two columns)
│   ├── MediaGallery
│   │   ├── Vertical thumbnail strip (left, the selected thumbnail has a dark outline)
│   │   ├── Main image on a white panel with large rounded corners
│   │   └── Previous / next image buttons
│   └── PurchasePanel
│       ├── Store row: logo, name, rating "4.9 ★ (274.1k)", ⋯ menu
│       ├── Product title
│       ├── Stars + "1.4k ratings" link to reviews
│       ├── Social-proof badge ("300+ bought in past month", grey pill)
│       ├── Price
│       ├── Variant pickers (when the product has variants)
│       ├── Quantity stepper (−, value, +) in a pill
│       ├── Add to cart (full-width brand pill, becomes "✓ Added to cart")
│       ├── Buy now (full-width black pill)
│       ├── Save | Share (two white pills side by side)
│       └── Accordions: Highlights ("Summarized with AI"), Description (Read more),
│           Reviews (photo strip and review cards), Delivery & Returns
├── Store card with a Follow button ("Visit <store>")
├── "You might also like" rail
└── Category shelves
```

### 10.2 Purchase panel hierarchy

The page answers, in this order: who sells it, what it is, how well it is rated, how much it costs, which variant and quantity, and then the actions. Shop uses **two equal-width primary actions**: Add to cart (brand colour) and Buy now (black). For Kobbi, **Buy now starts a checkout for this store only**. Delivery and returns are store policies, shown in the Delivery & Returns accordion.

### 10.3 Gallery

- Use a large main image.
- Provide thumbnails when multiple images exist.
- Support keyboard navigation.
- Use zoom only when it improves inspection.
- Support video where available.
- On mobile, use a swipeable gallery with a visible position indicator.
- Do not hide the primary product image behind a carousel control.

### 10.4 Variants

- Use swatches for color where the color is visually meaningful.
- Use labelled buttons or a select for sizes and other discrete values.
- Show unavailable options as disabled, not silently removed, when doing so helps customers understand the range.
- Update image, price, stock, and product identifier when the variant changes.
- Announce changes accessibly.

### 10.5 Trust and delivery information

Make return policy, delivery information, seller identity, and customer review signals easy to find. Avoid vague statements like "secure" or "trusted" without an actionable explanation.

---

