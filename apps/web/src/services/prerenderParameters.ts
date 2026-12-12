import { listAllMockProducts, listMockCategoryPageSlugs, listMockStores } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { catalogApi } from "./catalogApi";

export async function listPrerenderedProductParameters(): Promise<{ storeSlug: string; productSlug: string }[]> {
  const products = catalogDataSource === "mock" ? listAllMockProducts() : (await catalogApi.getHomeFeed()).trendingStores.flatMap((storeWithProducts) => storeWithProducts.previewProducts);
  return products.map((product) => ({ storeSlug: product.storeSlug, productSlug: product.slug }));
}

export async function listPrerenderedStoreParameters(): Promise<{ storeSlug: string }[]> {
  const storeSlugs = catalogDataSource === "mock" ? listMockStores().map((store) => store.slug) : (await catalogApi.getHomeFeed()).trendingStores.map((storeWithProducts) => storeWithProducts.store.slug);
  return storeSlugs.map((storeSlug) => ({ storeSlug }));
}

export async function listPrerenderedCategoryParameters(): Promise<{ categorySlug: string }[]> {
  const categorySlugs = catalogDataSource === "mock" ? listMockCategoryPageSlugs() : (await catalogApi.listMarketplaceCategories()).filter((category) => !category.isCampaign).map((category) => category.slug);
  return categorySlugs.map((categorySlug) => ({ categorySlug }));
}
