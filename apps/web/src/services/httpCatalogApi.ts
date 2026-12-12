import { catalogEndpoints, type KobbiCatalogApi } from "@kobbi/api-contracts";
import { KobbiApiRequestError, requestKobbiApi } from "./apiClient";

async function requestData<ResponseData>(path: string, requestOptions?: RequestInit): Promise<ResponseData> {
  return (await requestKobbiApi<ResponseData>(path, requestOptions)).data;
}

async function requestDataOrNull<ResponseData>(path: string): Promise<ResponseData | null> {
  try {
    return await requestData<ResponseData>(path);
  } catch (error) {
    if (error instanceof KobbiApiRequestError && error.httpStatusCode === 404) {
      return null;
    }
    throw error;
  }
}

export function createHttpCatalogApi(): KobbiCatalogApi {
  return {
    listMarketplaceCategories: () => requestData(catalogEndpoints.marketplaceCategories()),
    getHomeFeed: () => requestData(catalogEndpoints.homeFeed()),
    getCategoryPage: (categorySlug) => requestDataOrNull(catalogEndpoints.categoryPage(categorySlug)),
    listDeals: () => requestData(catalogEndpoints.deals()),
    searchSuggestions: (query, storeSlug) => requestData(catalogEndpoints.searchSuggestions(query, storeSlug)),
    getStore: (storeSlug) => requestDataOrNull(catalogEndpoints.store(storeSlug)),
    listStoreProducts: (storeSlug, query) => requestData(catalogEndpoints.storeProducts(storeSlug, query)),
    getProductPage: (storeSlug, productSlug) => requestDataOrNull(catalogEndpoints.productPage(storeSlug, productSlug)),
    priceStoreCarts: (cartLines) => requestData(catalogEndpoints.storeCarts(), { method: "POST", body: JSON.stringify({ lines: cartLines }) }),
    getEditableStoreAppearance: (storeSlug) => requestData(catalogEndpoints.storeAppearance(storeSlug)),
    updateStoreAppearance: (storeSlug, appearance) => requestData(catalogEndpoints.storeAppearance(storeSlug), { method: "PUT", body: JSON.stringify(appearance) }),
  };
}
