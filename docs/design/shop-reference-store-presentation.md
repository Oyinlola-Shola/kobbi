# Shop reference: store presentation

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 7. Store presentation system

This is the most important section for a multi-vendor marketplace.

### 7.1 Store card versus store page

A **store card** is a compact introduction to a merchant in discovery feeds. A **store page** is the merchant's own destination within the shared marketplace shell.

Keep these separate. A store card should be lightweight and scannable. A store page should allow deeper brand storytelling, collection browsing, filters, and product discovery.

### 7.2 Store card anatomy

Observed on shop.com (Trending stores and category store rails):

```text
StoreCard (link to the store, about 330 × 500px, radius about 28px)
├── StoreCover (full-bleed photograph covering the whole card, dark tint)
├── StoreIdentity (centred over the cover)
│   ├── Store wordmark logo (white)
│   └── Rating and review count (white, small)
└── PreviewRow (bottom band in a colour that matches the cover)
    ├── StoreProductPreview
    └── StoreProductPreview
```

Behaviour:

- Clicking the cover or logo opens the store.
- Product previews open their own product pages.
- Save buttons act on individual products and never navigate.
- Discovery cards have **no Follow button**. Follow lives on the store page and the product page.
- If a store has no eligible previews, show the cover and identity at a shorter height instead of leaving a blank band.

### 7.3 Store cover image

The cover is the main expression of a store's identity, and it fills the whole card.

- Use lifestyle, campaign, or product-in-context photography.
- Keep the focal point in the upper-middle area. The logo sits in the centre and previews cover the bottom third.
- Apply a uniform dark tint (about 25–35% black) so the white logo and rating meet contrast requirements.
- Use `object-fit: cover`.
- Do not force every store into the same image colour or aesthetic.

### 7.4 Store logo and identity block

Shop uses the store's **wordmark rendered in white**, centred on the cover, rather than a separate avatar and a plain-text name. Kobbi follows this: stores upload a light (white or transparent) wordmark. When a store has none, render the store name in white display type in the same position.

Display order: wordmark, then rating with count. Use a neutral rating treatment. If a store has no rating yet, show no rating rather than a fake 5.0.

### 7.5 Store product previews

Two square previews sit side by side in white frames with rounded corners, overlapping the bottom of the cover.

- Trending stores: a dark translucent **price pill** in the top-left corner.
- Category store rails: **no price pill**.
- A frosted round save button appears in the bottom-right corner on hover or keyboard focus.
- The product title is not visible. It is the image's accessible name ("View <title> details").

### 7.6 Store page anatomy

A merchant page should preserve the shared platform header and introduce its brand inside the page body.

Recommended page structure:

```text
GlobalHeader
└── StorefrontPage
    ├── StoreAnnouncement (optional)
    ├── StoreHeader
    │   ├── Cover / brand background
    │   ├── Store logo
    │   ├── Store name
    │   ├── Rating / review count
    │   ├── Follow action
    │   └── Store information / links
    ├── StoreNavigation
    │   ├── Home
    │   ├── Featured collections
    │   ├── Categories
    │   └── Optional posts / video
    ├── FeaturedCollection / campaign
    ├── CollectionLists
    ├── FeaturedProducts
    ├── ProductCatalog
    │   ├── Sort
    │   ├── Filter controls
    │   └── Product grid
    └── StoreFooter / marketplace footer
```

Not every merchant needs every section. The page should adapt to the store's available content while keeping its basic structure predictable.

### 7.7 How stores should look different

The platform should not generate a totally different layout for every merchant. Instead, use **controlled brand expression**.

| Store category | Cover direction | Collection presentation | Product media |
|---|---|---|---|
| Fashion | Editorial model/lifestyle image, lookbook | New arrivals, clothing types, seasonal edits | Model shots, flat lays, detail crops |
| Beauty | Product texture, skin/lifestyle, ingredient mood | Skin care, makeup, hair, routines | Clean packshots, swatches, texture imagery |
| Home | Styled room, interior vignette | Room, furniture, lighting, decor | Product in-room plus detail image |
| Electronics | Minimal product/lifestyle technology scene | Devices, accessories, bundles | Neutral packshot, ports, scale, use case |
| Fitness | Training/lifestyle action | Equipment, apparel, recovery, nutrition | Action shot plus clear product detail |
| Food and drink | Ingredient / serving photography | Pantry, snacks, drinks, bundles | Clear packaging and serving context |
| Gifts / personalized | Emotion-led product photography | Recipient, occasion, custom gifts | Finished personalized item and options |
| Pets | Warm pet lifestyle image | Dogs, cats, toys, care | Product with animal for scale/use |

Variation may come from the merchant's image and color choices, not from a different button system or a completely new page grid.

### 7.8 Store collections

Collection lists are the merchant's merchandising system. A store can group products into named collections and choose the order in which those collections appear.

Recommended collection card:

- Cover image.
- Collection title.
- Optional item count.
- Optional short description.
- Entire card opens the collection.

A collection should have a clear cover image. The cover can be a best-selling item, a lifestyle image, or a curated image representing the set.

### 7.9 Store filters and sorting

Provide filters only when the store's inventory supports meaningful options.

Possible filters:

- Product category/type.
- Price range.
- Availability.
- Color.
- Size.
- Brand or material where appropriate.
- Rating where review data is available.

Sorting:

- Featured.
- Best selling.
- Newest.
- Price low to high.
- Price high to low.

On desktop, filters can live in a horizontal toolbar or a left sidebar. On mobile, use a filter drawer with active-filter chips displayed outside the drawer.

---

