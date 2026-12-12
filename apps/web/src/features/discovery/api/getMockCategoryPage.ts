import { listMockProductsForCategory } from "@/features/products/api/getMockProducts";
import { mockPhotographUrl } from "@/features/products/mocks/mockImageUrls";
import { findMockStore, toStoreSummary } from "@/features/stores/api/getMockStores";
import { mockCategoryEditorials } from "../mocks/mockCategoryEditorials";
import { mockMarketplaceCategories } from "../mocks/mockMarketplaceCategories";
import type { CategoryLinkTile, CategoryPageData } from "../types/categoryPageTypes";

function buildStoreCollectionTiles(storeSlugs: string[]): CategoryLinkTile[] {
  return storeSlugs.flatMap((storeSlug) => {
    const store = findMockStore(storeSlug);
    return (store?.collections ?? []).map((collection) => ({ title: collection.name, description: null, imageUrl: collection.imageUrl, href: `/stores/${storeSlug}` }));
  });
}

function linkToStore(storeSlug: string | undefined, fallbackHref: string): string {
  return storeSlug ? `/stores/${storeSlug}` : fallbackHref;
}

export function listMockCategoryPageSlugs(): string[] {
  return mockMarketplaceCategories.filter((category) => !category.isCampaign).map((category) => category.slug);
}

export function getMockCategoryPage(categorySlug: string): CategoryPageData | undefined {
  const category = mockMarketplaceCategories.find((marketplaceCategory) => marketplaceCategory.slug === categorySlug && !marketplaceCategory.isCampaign);
  if (!category) {
    return undefined;
  }
  const products = listMockProductsForCategory(categorySlug);
  const storeSlugsBySize = [...new Set(products.map((product) => product.storeSlug))].sort((first, second) => products.filter((product) => product.storeSlug === second).length - products.filter((product) => product.storeSlug === first).length);
  const editorials = mockCategoryEditorials[categorySlug] ?? { editorials: [], curations: [] };
  const relatedCategories = mockMarketplaceCategories.filter((marketplaceCategory) => !marketplaceCategory.isCampaign && marketplaceCategory.slug !== categorySlug);
  const collectionTiles = buildStoreCollectionTiles(storeSlugsBySize);
  const spotlightStoreProfile = storeSlugsBySize[0] ? findMockStore(storeSlugsBySize[0]) : undefined;
  return {
    category,
    subcategoryPills: collectionTiles,
    editorialTiles: editorials.editorials.map((title, tileIndex) => ({ title, description: null, imageUrl: mockPhotographUrl(`editorial-${categorySlug}-${tileIndex}`, 800, 340), href: linkToStore(storeSlugsBySize[tileIndex % Math.max(storeSlugsBySize.length, 1)], category.href) })),
    topRatedProducts: [...products].sort((first, second) => (second.rating ?? 0) - (first.rating ?? 0)).slice(0, 12),
    newThisWeekProducts: [...products].reverse().slice(0, 12),
    collectionTiles: collectionTiles.slice(0, 4),
    spotlightStore: spotlightStoreProfile ? { store: toStoreSummary(spotlightStoreProfile), previewProducts: products.filter((product) => product.storeSlug === spotlightStoreProfile.slug).slice(0, 3) } : null,
    bestsellerProducts: [...products].sort((first, second) => (second.reviewCount ?? 0) - (first.reviewCount ?? 0)).slice(0, 12),
    curationTiles: editorials.curations.map(([title, description], tileIndex) => ({ title, description, imageUrl: mockPhotographUrl(`curation-${categorySlug}-${tileIndex}`, 800, 340), href: relatedCategories[tileIndex]?.href ?? "/" })),
  };
}
