# Shop reference: information architecture and routes

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 5. Overall application structure

### 5.1 Main information architecture

```text
Application
├── Global shell
│   ├── Announcement / campaign strip (optional)
│   ├── Primary header
│   │   ├── Brand mark
│   │   ├── Explore / categories
│   │   ├── Deals
│   │   ├── Global search
│   │   ├── Sign in / account
│   │   ├── Order tracking
│   │   └── Cart
│   ├── Main content
│   └── Footer
│
├── Discovery
│   ├── Home
│   ├── Explore / categories
│   ├── Deals
│   ├── Search results
│   ├── Editorial collections
│   └── Trending stores
│
├── Merchant experience
│   ├── Storefront home
│   ├── Store collections
│   ├── Store category listing
│   ├── Store posts / videos (when supported)
│   └── Merchant information
│
├── Product experience
│   ├── Product detail
│   ├── Variant selection
│   ├── Reviews and ratings
│   ├── Related products
│   └── Add-to-cart / checkout entry
│
└── Customer utilities
    ├── Saved products
    ├── Followed stores
    ├── Cart
    ├── Orders / tracking
    ├── Account / profile
    └── Shopping assistant
```

### 5.2 Shared shell rules

The global shell stays visually consistent between discovery, category, search, and merchant pages.

- Header alignment and control locations should not jump between routes.
- Keep the current marketplace identity visible even when entering a store.
- The merchant identity appears inside the page body, not by replacing the global marketplace brand.
- The cart and account utilities retain their global behavior.
- The footer is shared, but can be omitted or simplified in focused checkout flows.

### 5.3 Navigation model

Desktop:

- Persistent or sticky top navigation.
- Brand mark on the left.
- Explore and Deals links near the brand.
- Search occupies the widest central area.
- Order tracking, cart, and Sign in controls sit on the right. There is no hamburger menu on desktop. Shop also places an **Ask** assistant pill inside the search field; Kobbi leaves it out until the backend has an assistant service.
- A secondary category strip can appear below the header where useful.

Mobile:

- Compact brand and utility controls in the top bar.
- Search remains easy to access.
- Use a bottom navigation only if the product has enough primary destinations to justify it.
- Do not force every desktop navigation link into a crowded hamburger menu.
- Preserve a fast path to search, saved items, and cart.

### 5.4 Search entry and suggestions

Search should accept store names, product names, brands, and category terms.

Suggested search overlay content:

1. Recent searches.
2. Trending searches.
3. Popular categories.
4. Matching stores.
5. Matching products.

A suggestion row should show a small image or merchant mark, a primary label, and a muted category or store label. Keyboard navigation must work. Escape closes the overlay. Enter submits the selected or typed query.

Search results should make it possible to distinguish stores from products. Use tabs or filter chips where there are multiple result types, not a mixed feed with no labels.

---

## 19. Recommended route map

```text
/                          Marketplace homepage (app/(marketplace)/page.tsx)
/categories                Explore (all categories)
/categories/:categorySlug  Category landing page
/deals                     Deals landing page
/search?q=...              Search results
/campaigns/:campaignSlug   Campaign or curation page
/stores/:storeSlug         Store page
/products/:productSlug     Product detail
/carts                     Store carts (buyer)
/orders                    Orders, tracking, and receipt confirmation (buyer)
/wishlist                  Saved products (buyer)
```

These routes follow the route groups in [frontend-architecture.md](../architecture/frontend-architecture.md). Shop uses `/m/:handle` for stores and `/categories/:id/:slug` for categories. Kobbi uses readable slugs instead.

---

