import type { ProductPageData } from "@kobbi/api-contracts";
import { mockMarketplaceCategories } from "./categories";
import { getMockProductDetail } from "./productDetail";
import { buildMockProductIdentifier, listMockProductsForCategory, listMockProductsForStore } from "./products";
import { findMockStore, toStoreSummary } from "./storeQueries";

const maximumRecommendations = 16;

export function getMockProductPage(storeSlug: string, productSlug: string): ProductPageData | undefined {
  const product = getMockProductDetail(buildMockProductIdentifier(storeSlug, productSlug));
  const storeProfile = findMockStore(storeSlug);
  if (!product || !storeProfile) {
    return undefined;
  }
  const category = product.categorySlug === null ? undefined : mockMarketplaceCategories.find((marketplaceCategory) => marketplaceCategory.slug === product.categorySlug);
  const categoryProducts = product.categorySlug === null ? [] : listMockProductsForCategory(product.categorySlug);
  const otherProducts = [...listMockProductsForStore(storeSlug), ...categoryProducts].filter((candidate) => candidate.id !== product.id);
  return {
    product,
    store: toStoreSummary(storeProfile),
    recommendations: [...new Map(otherProducts.map((candidate) => [candidate.id, candidate])).values()].slice(0, maximumRecommendations),
    categoryName: category?.name ?? "Explore",
    categoryHref: category?.href ?? "/categories/home",
    categoryTileColor: category?.tileColor ?? "#121212",
    categoryPreviewProducts: categoryProducts.filter((candidate) => candidate.id !== product.id).slice(0, 4),
  };
}
