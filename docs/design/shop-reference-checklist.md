# Shop reference: checklist, scope, and sources

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 21. Quality checklist

### Visual consistency

- [ ] Same global header across discovery, category, store, and product pages.
- [ ] Consistent content width and horizontal gutters.
- [ ] Shared typography scale and spacing scale.
- [ ] Product images use predictable aspect ratios per context.
- [ ] Glass appears only on floating surfaces.
- [ ] Shadows are restrained and purposeful.
- [ ] Dark mode preserves readable imagery and sufficient contrast.

### Merchant presentation

- [ ] Store cover and logo are separate assets.
- [ ] Store name and rating are readable.
- [ ] Rating count is based on actual data.
- [ ] Follow action is distinct from store navigation.
- [ ] Product previews link to the correct products.
- [ ] Store collections have meaningful cover images.
- [ ] Each store feels distinctive without changing the shared component system.

### Product cards

- [ ] Merchant identity is visible.
- [ ] Product title is readable and clamped consistently.
- [ ] Current price is prominent.
- [ ] Compare-at price appears only when valid.
- [ ] Save control works independently from navigation.
- [ ] Product image has a useful fallback.

### Functionality

- [ ] Search supports stores, products, and categories.
- [ ] Filters and sort preserve query state.
- [ ] Saved and followed states are persisted.
- [ ] Cart state is consistent across routes.
- [ ] Variant changes update price and availability.
- [ ] Delivery eligibility is visible where it affects purchase.
- [ ] Loading and empty states preserve the page structure.

### Accessibility and performance

- [ ] Keyboard navigation works.
- [ ] Focus states are visible.
- [ ] Images have suitable alt text.
- [ ] Contrast meets WCAG AA for interface text.
- [ ] Reduced motion is respected.
- [ ] Images have reserved dimensions.
- [ ] Below-the-fold media is lazy-loaded.
- [ ] Initial hero and key content are prioritized.

---

## 22. What to replicate, and what not to copy blindly

### Preserve these patterns

- The unified multi-store shopping shell.
- Image-led categories and campaign cards.
- Store cards that combine cover, merchant identity, reputation, and product previews.
- Cross-store product discovery with visible merchant labels.
- Editorial collections that communicate a shopping idea rather than a single SKU.
- A consistent product-card system across categories.
- Search as a first-class entry point.
- A quiet, light visual foundation.

### Avoid these mistakes

- Turning the whole interface into glassmorphism.
- Showing every merchant as a plain logo inside a directory list.
- Giving every store a completely different layout.
- Hiding merchant identity on cross-store product cards.
- Using one generic card component for campaigns, stores, collections, and products.
- Overusing badges, pills, gradients, and floating shadows.
- Showing meaningless star ratings or fake discount labels.
- Using tiny text to fit too many products in one row.
- Making the homepage a monotonous grid with no editorial rhythm.

---

## 23. Reference notes and source links

The following public resources were used to verify the platform's purpose and its documented merchant and discovery capabilities. The visual observations in this document come from reviewing the live homepage and its rendered page content on **11 December 2026**. The homepage (all sections, including the lazily loaded ones), a category page, a product page, a store page, and the cart were all inspected as rendered pages.

1. [Shop homepage](https://shop.com/) — global header, category shortcuts, campaigns, trending stores, product discovery, editorial curation, and footer.
2. [What is Shop?](https://shop.com/what-is-shop) — the platform proposition around discovery, stores, saved items, carts, and order tracking.
3. [Getting started with Shop](https://help.shop.app/en/shop/getting-started) — Shop's role as a shopping destination and its browse, follow, save, purchase, payment, and order capabilities.
4. [Discover stores and products in Shop](https://help.shop.app/en/shop/shopping/discover) — search, personalized discovery, store and product suggestions, saved items, and feed content.
5. [Using the Shop website](https://help.shop.app/en/shop/shopping/shop-on-the-web) — web browsing, search, sign-in requirements, and web/app feature differences.
6. [Customizing your Shop Store](https://help.shopify.com/en/manual/online-sales-channels/shop/manage-shop-store/customize) — store profile, appearance, header, collections, navigation, and product details.
7. [Customizing the Shop Store homepage](https://help.shopify.com/en/manual/online-sales-channels/shop/manage-shop-store/customize/shop-store) — merchant header, logo/background media, collections, and collection-list configuration.
8. [Managing products, categories, and collections on Shop](https://help.shopify.com/en/manual/online-sales-channels/shop/manage-shop-store/products-and-collections) — product eligibility, publishing, and collection management.
9. [Customizing Shop Store product detail pages](https://help.shopify.com/en/manual/online-sales-channels/shop/manage-shop-store/customize/product-page) — documented product page blocks including images, product groups, shoppable video, slideshows, and video.
10. [Shop is now at shop.com](https://changelog.shopify.com/posts/shop-is-now-at-shop-com) — Shopify's announcement of the web experience moving to shop.com on 29 September 2026.

---

## 24. Final design direction

The strongest interpretation of this reference is a **minimal editorial commerce marketplace with controlled merchant branding**.

Keep the marketplace shell stable and calm. Let photography, category edits, and store covers bring personality. Use a shared store template so customers understand where they are and how to shop, while giving merchants enough room to express their own look. Give products a consistent card anatomy, make the seller visible, and use frosted glass only for a few floating controls where it improves layering. Kobbi keeps its own brand colour and adds what Shop lacks: escrow status, single-store checkout, and visible "Sponsored" labels.

