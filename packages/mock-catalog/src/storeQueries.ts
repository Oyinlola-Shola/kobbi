import type { ProductSummary, StoreAppearance, StoreProductQuery, StoreProductSortOrder, StoreProfile, StoreSummary } from "@kobbi/api-contracts";
import { findMockProductImageFolder, listMockProductsForStore } from "./products";
import { mockStoreProfiles } from "./stores";

export const defaultStoreProductQuery: StoreProductQuery = { collectionSlug: null, isOnSaleOnly: false, isInStockOnly: false, maximumPriceMinor: null, sortOrder: "featured" };

export function listMockStores(): StoreProfile[] {
  return mockStoreProfiles;
}

export function findMockStore(storeSlug: string): StoreProfile | undefined {
  return mockStoreProfiles.find((store) => store.slug === storeSlug);
}

export function toStoreSummary(store: StoreProfile, appearanceOverride?: StoreAppearance): StoreSummary {
  return {
    slug: store.slug,
    name: store.name,
    tagline: store.tagline,
    coverImageUrl: store.coverImageUrl,
    cardColor: store.cardColor,
    pageColor: store.pageColor,
    glassColor: store.glassColor,
    wordmarkStyle: store.wordmarkStyle,
    rating: store.rating,
    reviewCount: store.reviewCount,
    appearance: appearanceOverride ?? store.appearance,
  };
}

function matchesCollection(store: StoreProfile, product: ProductSummary, collectionSlug: string | null): boolean {
  if (!collectionSlug) {
    return true;
  }
  const collection = store.collections.find((storeCollection) => storeCollection.slug === collectionSlug);
  const imageFolder = findMockProductImageFolder(product.id) ?? "";
  return collection ? collection.productCategoryFolders.some((folder) => imageFolder.startsWith(`${folder}/`)) : true;
}

const sortComparators: Record<StoreProductSortOrder, (first: ProductSummary, second: ProductSummary) => number> = {
  featured: (first, second) => (second.reviewCount ?? 0) - (first.reviewCount ?? 0),
  newest: (first, second) => second.slug.localeCompare(first.slug),
  priceAscending: (first, second) => first.price.amountMinor - second.price.amountMinor,
  priceDescending: (first, second) => second.price.amountMinor - first.price.amountMinor,
};

export function queryMockStoreProducts(store: StoreProfile, filters: StoreProductQuery): ProductSummary[] {
  return listMockProductsForStore(store.slug)
    .filter((product) => matchesCollection(store, product, filters.collectionSlug))
    .filter((product) => !filters.isOnSaleOnly || product.compareAtPrice !== null)
    .filter((product) => !filters.isInStockOnly || product.isInStock)
    .filter((product) => filters.maximumPriceMinor === null || product.price.amountMinor <= filters.maximumPriceMinor)
    .sort(sortComparators[filters.sortOrder]);
}
