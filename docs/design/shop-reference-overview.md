# Shop reference: intent and observations

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 1. Design intent

Build a multi-store shopping destination that feels like one coherent product, while allowing every merchant to retain a recognizable visual identity.

The reference is Shopify's Shop discovery experience. It is not a conventional single-brand e-commerce homepage. The homepage acts as a discovery layer across many independent merchants. Customers can browse editorial campaigns, explore categories, discover stores, compare products from different sellers, save products, follow stores, search, and move into a merchant's branded storefront.

The design system has two jobs:

1. **Unify the marketplace.** Navigation, page structure, typography, product metadata, controls, and interaction patterns should feel consistent everywhere.
2. **Preserve merchant character.** Store imagery, logos, cover artwork, collections, promotional colors, and product photography should make individual sellers feel distinct without allowing each store to redesign the entire platform.

### Design principles

- **Editorial before transactional.** Discovery pages should feel curated, not like an endless inventory table.
- **Product imagery leads.** Let photography and campaign artwork create most of the visual interest.
- **One marketplace, many identities.** Store banners and logos can vary; product-card anatomy and navigation should not.
- **Quiet surfaces.** Keep the background light and low-noise. Reserve strong color for campaign art, discounts, selected states, and important actions.
- **Useful density.** Give products enough room to be understood, but show several products and merchants within a comfortable scroll.
- **Progressive detail.** Show the essential information first. Reveal sizes, filters, delivery information, reviews, and other detail at the appropriate level.
- **Trust is visible.** Merchant identity, rating, review volume, price, discount, delivery and policy information must not be hidden behind decorative UI.

---

## 2. What is observed on shop.com

This section records visible patterns from the live website and its accessible page content. It is not a claim about the site's internal component code or exact CSS values.

### 2.1 Global header

The header is a solid white bar with a thin bottom border. It stays fixed at the top while the page scrolls, and the category rail stays fixed directly beneath it. There is no hamburger menu on desktop. Left to right:

- The Shop wordmark (links home).
- **Explore** and **Deals** text links. The current page's link gets a light grey pill background.
- A wide pill-shaped search field labelled "Search products and stores". Its placeholder rotates through hints ("What are you shopping for?", "Find a store", "Search for products", "Start with a category", "Look up a style"), and each new hint animates in letter by letter.
- An **Ask** pill inside the right end of the search field (shopping assistant).
- A round **order tracking** icon button.
- A round **cart** icon button. When the cart has items, it fills with the brand colour and shows the item count beside the icon.
- A filled pill **Sign in** button with a soft coloured glow.

Search sits in the middle because it is the fastest route from a broad intent to a product or store.

### 2.2 Category rail

A single horizontal row sits under the header. Each item is a **small round thumbnail with the label beside it**, not a tile. The row scrolls sideways, and its right edge fades out. Campaign links come first and use an accent colour (**Holiday Sale** in red, then **Gifts**), followed by the permanent categories: Beauty, Women, Men, Baby & toddler, Sporting goods, Fitness & nutrition, Food & drinks, Toys & games, Pet supplies, and Home.

### 2.3 Hero carousel

The first block is a full-width carousel of large image cards with rounded corners (about 24px). Each slide has a large, heavy, white headline and one supporting line in the lower-left corner, with a single purple pill **Shop now** button. Slides observed: "Last gifts, fast gifts", "The winter style edit", and "Shop is all about you". The carousel auto-advances. Dot pagination sits beside the button (the active dot is wider), and there is a **Pause** button. Headlines animate in letter by letter.

### 2.4 Platform introduction

"Shop is all about you. All the stores you love. All your order tracking. All your carts, deals, and saves. All in one spot." is **the third hero slide**, not a separate panel. Its button is **Shop now**.

### 2.5 Continue (per-store cart resume)

When a buyer has items in a cart, a **Continue** section appears directly under the hero. A white card shows the store logo, store name, the subtotal, a stack of item thumbnails with a count badge, and a full-width grey pill **Continue to checkout**. Large tiles for the cart's products sit beside the card, each with a price pill. There is one card per store, which mirrors the per-store cart.

### 2.6 Trending stores

A horizontal rail of tall store cards (about 330 × 500 px, radius about 28px) with previous and next arrow buttons. The previous arrow is hidden at the start of the rail. Each card has:

1. A full-bleed cover photograph that fills the whole card, with a dark tint so white text stays readable.
2. The store's **wordmark logo in white, centred over the cover** (not a separate identity block, and no plain-text store name).
3. The rating and review count centred under the logo ("4.6 ★ (24.4k)").
4. Two square product previews side by side along the bottom, in white rounded frames that overlap the cover. The card's bottom band takes a colour that matches the cover.
5. A dark translucent **price pill** in the top-left corner of each preview.
6. A frosted round **save (heart) button** that appears in the bottom-right corner of a preview on hover.

There is **no Follow button** on these cards. The whole card links to the store, and each preview links to its product.

### 2.7 Trending product categories

A tab list labelled "Trending product categories", displayed as **very large kinetic typography**. Category names (Beauty, Women, Men, Home, Fitness, and so on) sit in one horizontal line. The selected word is centred in black, and a product cutout image or video floats over it. The neighbouring words are pale grey and fade out at the edges. The tabs **auto-advance** every few seconds and loop forever. Clicking a word selects it. Below the words, a product rail shows products from that category, from many stores. Each product card has a square image with rounded corners, the store name, a title that is cut off with an ellipsis, stars with a count, and the price with a struck-through compare-at price.

### 2.8 Category store rails

Next is a heading such as **Home ›**, which links to the category page, followed by a rail of store cards in the same format as Trending stores, but the product previews have **no price pills**.

### 2.9 In the spotlight

A horizontal bento grid that mixes **curation tiles** with product tiles. A curation tile ("Elevated loungewear", "Faux-fur winter coats") is a large image with a dark gradient, a big white title, and a round arrow button. Product tiles come in small and large sizes. Each shows a price pill, or a red "30% off" pill, plus a save button, with the store name and title available on hover.

### 2.10 Discover something you love

A very large, centred, black headline. Product cutouts float between and over the words and animate into place as they scroll into view.

### 2.11 Curated collections

A looping carousel of 12 tall portrait cards ("Polished winter fits", "Silver jewelry edit", and others). Each card has a full-bleed image, a fanned stack of three product thumbnails in the top-left corner, and a bottom gradient with the title and a one-line description.

### 2.12 Footer

A QR code for the app, the Shop wordmark, and the tagline "Shopping designed around you." Below them are four link columns (Learn more, Get started, Social, Legal), App Store and Google Play badges, then a bottom row with the copyright, Language, and "Powered by Shopify".

### 2.13 Content types are distinct

- A product card sells one item.
- A store card introduces a merchant through its cover and products.
- A curation tile or card sells a shopping idea.
- A campaign slide promotes a time-bound message.

Do not force these into one generic card component.

---

