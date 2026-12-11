# Shop reference: data model and implementation

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 18. Suggested frontend component/data relationships

The structure should model merchants, collections, and products as related entities rather than duplicating the same seller data inside each presentation component.

```text
Marketplace
  ├── Store[]
  │     ├── StoreProfile
  │     ├── StoreMedia
  │     ├── StoreCollection[]
  │     │      └── ProductReference[]
  │     └── StorePost[] (optional)
  │
  ├── Product[]
  │     ├── ProductMedia[]
  │     ├── ProductVariant[]
  │     ├── Price
  │     ├── Inventory / availability
  │     ├── Rating summary
  │     └── Store reference
  │
  ├── Campaign[]
  ├── Category[]
  ├── EditorialCollection[]
  ├── ProductRecommendation[]
  ├── SavedProduct[]
  ├── FollowedStore[]
  └── Cart[] / CartItem[]
```

### 18.1 Store model (illustrative)

```ts
type Store = {
  id: string;
  slug: string;
  name: string;
  description?: string;
  logoUrl?: string;
  coverMedia?: {
    type: "image" | "video";
    url: string;
    alt?: string;
  };
  accentColor?: string;
  rating?: number;
  reviewCount?: number;
  isFollowed?: boolean;
  announcement?: string;
  collections: StoreCollection[];
};
```

### 18.2 Product model (illustrative)

Money always uses `MinorCurrencyAmount` (`{ amountMinor, currency }`) from `@kobbi/api-contracts`. The client formats it for display only, and never calculates totals or discounts.

```ts
type Product = {
  id: string;
  slug: string;
  storeId: string;
  title: string;
  description?: string;
  media: ProductMedia[];
  price: MinorCurrencyAmount;
  compareAtPrice?: MinorCurrencyAmount;
  discountLabel?: string;
  isSponsored: boolean;
  rating?: number;
  reviewCount?: number;
  availability: "in_stock" | "out_of_stock" | "preorder";
  variants?: ProductVariant[];
};
```

### 18.3 Collection model (illustrative)

```ts
type StoreCollection = {
  id: string;
  storeId: string;
  title: string;
  description?: string;
  coverImageUrl?: string;
  productIds: string[];
  position: number;
};
```

### 18.4 Rendering rules

- A `TrendingStoreCard` receives one store and a small set of associated products.
- A `ProductCard` receives a product with its merchant reference resolved.
- A `StorefrontPage` receives a store, its curated collections, and the store's product catalog.
- An `EditorialCollectionCard` receives a curated collection and selected preview images.
- Do not infer a seller from the product title or image filename.
- Use real review counts and real discount data. Omit fields when unavailable.

---

## 20. Frontend implementation guidance

### 20.1 Styling approach

- Define design tokens centrally.
- Use shared primitives for buttons, chips, ratings, prices, cards, and overlays.
- Keep merchant-specific presentation data-driven.
- Avoid one-off hardcoded colors and spacing values across pages.
- Separate layout components from business/data components.
- Use CSS grid for product catalogs and flexbox for one-dimensional rails.
- Use container queries where a reusable component needs to adapt to its actual rendered width.

### 20.2 Suggested CSS layout patterns

```css
.page-container {
  width: min(100% - 2rem, 90rem);
  margin-inline: auto;
}

.product-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

@media (min-width: 48rem) {
  .product-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.25rem;
  }
}

@media (min-width: 64rem) {
  .product-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1.5rem;
  }
}

.horizontal-rail {
  display: grid;
  grid-auto-flow: column;
  grid-auto-columns: minmax(11rem, 1fr);
  overflow-x: auto;
  overscroll-behavior-inline: contain;
  scroll-snap-type: inline mandatory;
  scrollbar-width: none;
}

.horizontal-rail > * {
  scroll-snap-align: start;
}
```

### 20.3 Image loading

- Use responsive `srcset`/`sizes` or the framework's image component.
- Lazy-load images below the initial viewport.
- Prioritize the first hero and first visible product images.
- Reserve media dimensions to prevent layout shift.
- Use modern formats such as WebP or AVIF where supported.
- Do not lazy-load the main hero if it is the largest initial visual.

### 20.4 Data and state

The UI should be driven by backend data and customer state:

- Region and currency.
- Shipping eligibility.
- Personalization and browsing activity.
- Followed stores.
- Saved products.
- Current offers.
- Product stock and variants.
- Cart state.

Never show a product as purchasable when the current customer cannot buy it in their location. The Shop help documentation notes that discovery can be personalized and results may be filtered to stores that ship to the user's location.

---

