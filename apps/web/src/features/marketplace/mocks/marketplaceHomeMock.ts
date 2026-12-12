import { mockMarketplaceCategories } from "@/features/discovery/mocks/mockMarketplaceCategories";
import { listMockProductsForCategory, listMockProductsForStore } from "@/features/products/api/getMockProducts";
import { mockPhotographUrl } from "@/features/products/mocks/mockImageUrls";
import { findMockStore, toStoreSummary } from "@/features/stores/api/getMockStores";
import type { CategoryProductGroup, CuratedCollection, HeroSlide, MarketplaceHome, SpotlightGroup, StoreWithPreviewProducts } from "../types/marketplaceHomeTypes";

function storeWithBestSellers(storeSlug: string): StoreWithPreviewProducts[] {
  const store = findMockStore(storeSlug);
  if (!store) {
    return [];
  }
  const previewProducts = [...listMockProductsForStore(storeSlug)].sort((first, second) => (second.reviewCount ?? 0) - (first.reviewCount ?? 0)).slice(0, 2);
  return [{ store: toStoreSummary(store), previewProducts }];
}

const heroSlides: HeroSlide[] = [
  { id: "all-about-you", headline: "Kobbi is all about you", supportingText: "All the stores you love. Every order tracked. Every store cart, deal, and save. All in one place.", imageUrl: mockPhotographUrl("hero-about", 1600, 580), callToActionLabel: "Shop now", callToActionHref: "/deals", callToActionTone: "brand" },
  { id: "fast-gifts", headline: "Last gifts, fast gifts", supportingText: "There's still time to find something special.", imageUrl: mockPhotographUrl("hero-gifts", 1600, 580), callToActionLabel: "Shop now", callToActionHref: "/deals", callToActionTone: "brand" },
  { id: "owambe-edit", headline: "The Owambe style edit", supportingText: "From aso-ebi statements to everyday staples.", imageUrl: mockPhotographUrl("hero-style", 1600, 580), callToActionLabel: "Shop womenswear", callToActionHref: "/categories/women", callToActionTone: "glass" },
];

const trendingStoreSlugs = ["adire-atelier", "glow-lagos", "eko-kicks", "scent-of-ibadan", "kola-timepieces", "shade-house", "tailor-and-thread"];
const homeCategoryStoreSlugs = ["oja-home", "lekki-living", "abuja-kitchen-co", "mama-put-pantry", "ilu-sports"];
const switcherCategorySlugs = ["beauty", "women", "men", "home", "food-and-drinks", "sporting-goods"];

const categoryProductGroups: CategoryProductGroup[] = switcherCategorySlugs.flatMap((categorySlug) => {
  const category = mockMarketplaceCategories.find((marketplaceCategory) => marketplaceCategory.slug === categorySlug);
  const products = listMockProductsForCategory(categorySlug).slice(0, 12);
  return category && products.length > 0 ? [{ categorySlug, categoryName: category.name, featuredImageUrl: category.thumbnailUrl, products }] : [];
});

function createSpotlightGroup(categorySlug: string, curationTitle: string): SpotlightGroup {
  return {
    curationSlug: `${categorySlug}-spotlight`,
    curationHref: `/categories/${categorySlug}`,
    curationTitle,
    curationImageUrl: mockPhotographUrl(`spotlight-${categorySlug}`, 600, 600),
    products: [...listMockProductsForCategory(categorySlug)].sort((first, second) => (second.compareAtPrice ? 1 : 0) - (first.compareAtPrice ? 1 : 0)).slice(0, 5),
  };
}

function createCollection(categorySlug: string, title: string, description: string): CuratedCollection {
  return {
    slug: `${categorySlug}-${title.toLowerCase().replace(/[^a-z0-9]+/g, "-")}`,
    href: `/categories/${categorySlug}`,
    title,
    description,
    imageUrl: mockPhotographUrl(`collection-${title}`, 660, 1004),
    thumbnailUrls: listMockProductsForCategory(categorySlug).slice(3, 6).map((product) => product.imageUrl),
  };
}

export const marketplaceHomeMock: MarketplaceHome = {
  heroSlides,
  trendingStores: trendingStoreSlugs.flatMap(storeWithBestSellers),
  categoryProductGroups,
  categoryStoreRail: { categorySlug: "home", categoryName: "Home", stores: homeCategoryStoreSlugs.flatMap(storeWithBestSellers) },
  spotlightGroups: [createSpotlightGroup("women", "Owambe-ready looks"), createSpotlightGroup("men", "Sharp weekday fits"), createSpotlightGroup("home", "Desk and den refresh")],
  discoverHeadlineImages: ["beauty", "men", "food-and-drinks"].flatMap((categorySlug) => {
    const product = listMockProductsForCategory(categorySlug)[1];
    return product ? [{ imageUrl: product.imageUrl, description: product.title }] : [];
  }),
  curatedCollections: [
    createCollection("women", "Polished evening fits", "Sequin gowns, structured bags, and gold heels."),
    createCollection("men", "The watch edit", "Leather straps, steel divers, and moonphases."),
    createCollection("beauty", "Makeup touch-ups", "Mascara, matte reds, and setting powder."),
    createCollection("sporting-goods", "Game day kit", "Footballs, rackets, and recovery protein."),
    createCollection("food-and-drinks", "Pantry staples", "Rice, oil, honey, and morning coffee."),
    createCollection("home", "Kitchen upgrade", "Woks, blenders, and spice racks."),
    createCollection("home", "Cosy corners", "Swing chairs, lamps, and terracotta."),
    createCollection("men", "Sunny day shades", "Aviators, round tints, and squares."),
  ],
};
