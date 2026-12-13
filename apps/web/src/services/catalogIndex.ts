import { catalogEndpoints, isCatalogIndex, type CatalogIndex } from "@kobbi/api-contracts";
import { listAllMockProducts, listMockCategoryPageSlugs, listMockStores } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "./apiClient";

export async function loadCatalogIndex(): Promise<CatalogIndex> {
  if (catalogDataSource === "mock") {
    return {
      storeSlugs: listMockStores().map((store) => store.slug),
      products: listAllMockProducts().map((product) => ({ storeSlug: product.storeSlug, productSlug: product.slug })),
      categorySlugs: listMockCategoryPageSlugs(),
    };
  }
  const { data } = await requestKobbiApi<unknown>(catalogEndpoints.catalogIndex());
  if (!isCatalogIndex(data)) {
    throw new Error("The public catalogue index response is invalid.");
  }
  return data;
}
