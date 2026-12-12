import { cacheLife } from "next/cache";
import { defaultStoreProductQuery } from "@kobbi/mock-catalog";
import { catalogApi } from "./catalogApi";

export async function loadMarketplaceCategories() {
  "use cache";
  cacheLife("hours");
  return catalogApi.listMarketplaceCategories();
}

export async function loadHomeFeed() {
  "use cache";
  cacheLife("minutes");
  return catalogApi.getHomeFeed();
}

export async function loadDeals() {
  "use cache";
  cacheLife("minutes");
  return catalogApi.listDeals();
}

export async function loadCategoryPage(categorySlug: string) {
  "use cache";
  cacheLife("minutes");
  return catalogApi.getCategoryPage(categorySlug);
}

export async function loadStore(storeSlug: string) {
  "use cache";
  cacheLife("minutes");
  return catalogApi.getStore(storeSlug);
}

export async function loadProductPage(storeSlug: string, productSlug: string) {
  "use cache";
  cacheLife("minutes");
  return catalogApi.getProductPage(storeSlug, productSlug);
}

export async function loadStoreProducts(storeSlug: string) {
  "use cache";
  cacheLife("minutes");
  return catalogApi.listStoreProducts(storeSlug, defaultStoreProductQuery);
}
