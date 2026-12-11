# Shop reference: accessibility, content, and components

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 15. Accessibility requirements

- Use semantic landmarks: `header`, `nav`, `main`, `section`, `footer`.
- Use a real heading hierarchy. Do not select heading levels for appearance alone.
- Provide useful alt text for meaningful product and campaign images.
- Decorative images should have empty alt text.
- Product save buttons need stateful accessible labels.
- Every icon-only control needs an accessible name.
- Ensure all controls are keyboard operable.
- Provide visible focus rings.
- Maintain WCAG AA contrast for text and essential UI.
- Do not encode a state using color alone.
- Ensure modal focus is trapped and returned to the triggering control.
- Announce asynchronous cart, save, and variant updates to assistive technology.
- Respect browser zoom and text scaling.

---

## 16. Image and content standards

### 16.1 Image quality

Product imagery is the main visual asset. Poor or inconsistent photography will make even a well-built interface look low quality.

- Use a consistent image pipeline and responsive sizes.
- Preserve the product's real color.
- Prefer clean packshots for products that need direct inspection.
- Use lifestyle images when scale, context, or emotional appeal matters.
- Do not stretch low-resolution logos.
- Avoid low-quality transparent PNG edges over dark or light backgrounds.
- Generate a neutral fallback when an item has no image, but do not use a broken-image icon as the normal placeholder.

### 16.2 Merchant media fields

A merchant should be able to provide:

- Logo/avatar.
- Store cover image or video.
- Brand accent color (optional, constrained).
- Store description.
- Social links.
- Announcement text (optional).
- Collection cover images.
- Product media.
- Posts or video where supported.

### 16.3 Product data required for discovery

A product should not appear as a useful discovery item without at least:

- Product title.
- Merchant identity.
- Primary image.
- Current price and currency.
- Product destination.

Rating, discount, availability, variant, and delivery information are displayed when real data exists.

---

## 17. Component inventory

Recommended frontend components. Names are illustrative and can be adapted to the repository's naming conventions.

### Global

- `AppShell`
- `SiteHeader`
- `MobileHeader`
- `PrimaryNavigation`
- `SearchInput`
- `SearchSuggestions`
- `AccountMenu`
- `OrderTrackingLink`
- `CartButton`
- `SiteFooter`

### Discovery

- `CategoryRail`
- `CategoryTile`
- `HeroCarousel`
- `ContinueSection`
- `CategoryProductSwitcher`
- `SpotlightSection`
- `DiscoverHeadline`
- `CuratedCollectionsCarousel`
- `CampaignCard`
- `EditorialCollectionCard`
- `ProductRail`
- `StoreRail`
- `TrendingStoreCard`
- `FeaturedStoreGrid`
- `ProductGrid`

### Storefront

- `StorefrontPage`
- `StoreHeader`
- `StoreCover`
- `StoreIdentity`
- `StoreRating`
- `FollowStoreButton`
- `StoreNavigation`
- `StoreCollectionList`
- `StoreCollectionCard`
- `StoreProductGrid`
- `StoreFilterBar`
- `StoreFilterDrawer`

### Product

- `ProductCard`
- `CompactProductCard`
- `DealProductCard`
- `ProductMediaGallery`
- `ProductInformation`
- `ProductPrice`
- `ProductRating`
- `VariantSelector`
- `QuantitySelector`
- `AddToCartButton`
- `SaveProductButton`
- `ProductDescription`
- `ReviewList`
- `RelatedProducts`

### Shared primitives

- `Button`
- `IconButton`
- `Badge`
- `Chip`
- `RatingDisplay`
- `PriceDisplay`
- `Divider`
- `Popover`
- `Dialog`
- `Drawer`
- `Skeleton`
- `EmptyState`
- `Toast`

---

