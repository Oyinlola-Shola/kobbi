import { mockMarketplaceCategories } from "@/features/discovery/mocks/mockMarketplaceCategories";
import { findMockStore, toStoreSummary } from "@/features/stores/api/getMockStores";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import type { ProductDetail, ProductSummary } from "../types/productTypes";
import { listMockProductsForCategory, listMockProductsForStore } from "./getMockProducts";
import { getMockProductDetail } from "./getMockProductDetail";

export type ProductPageData = {
  product: ProductDetail;
  store: StoreSummary;
  recommendations: ProductSummary[];
  categoryName: string;
  categoryHref: string;
  categoryTileColor: string;
  categoryPreviewProducts: ProductSummary[];
};

const maximumRecommendations = 16;

export function getMockProductPage(productSlug: string): ProductPageData | undefined {
  const product = getMockProductDetail(productSlug);
  const storeProfile = product ? findMockStore(product.storeSlug) : undefined;
  if (!product || !storeProfile) {
    return undefined;
  }
  const category = mockMarketplaceCategories.find((marketplaceCategory) => marketplaceCategory.slug === product.categorySlug);
  const otherProducts = [...listMockProductsForStore(product.storeSlug), ...listMockProductsForCategory(product.categorySlug)].filter((candidate) => candidate.slug !== product.slug);
  const recommendations = [...new Map(otherProducts.map((candidate) => [candidate.slug, candidate])).values()].slice(0, maximumRecommendations);
  return {
    product,
    store: toStoreSummary(storeProfile),
    recommendations,
    categoryName: category?.name ?? "Explore",
    categoryHref: category?.href ?? "/categories/home",
    categoryTileColor: category?.tileColor ?? "#121212",
    categoryPreviewProducts: listMockProductsForCategory(product.categorySlug).filter((candidate) => candidate.slug !== product.slug).slice(0, 4),
  };
}
