import type { KobbiCatalogApi, StoreAppearance } from "@kobbi/api-contracts";
import { mockMarketplaceCategories } from "./categories";
import { getMockCategoryPage } from "./categoryPage";
import { marketplaceHomeMock } from "./homeFeed";
import { getMockProductPage } from "./productPage";
import { listAllMockProducts } from "./products";
import { searchMockCatalog } from "./search";
import { buildMockStoreCarts } from "./storeCarts";
import { findMockStore, queryMockStoreProducts } from "./storeQueries";

const simulatedLatencyMilliseconds = 0;

function respond<ResponseData>(responseData: ResponseData): Promise<ResponseData> {
  return new Promise((resolve) => setTimeout(() => resolve(responseData), simulatedLatencyMilliseconds));
}

export function createMockCatalogApi(appearanceOverrides: Map<string, StoreAppearance> = new Map()): KobbiCatalogApi {
  return {
    listMarketplaceCategories: () => respond(mockMarketplaceCategories),
    getHomeFeed: () => respond(marketplaceHomeMock),
    getCategoryPage: (categorySlug) => respond(getMockCategoryPage(categorySlug) ?? null),
    listDeals: () => respond(listAllMockProducts().filter((product) => product.compareAtPrice !== null)),
    searchSuggestions: (query, storeSlug) => respond(searchMockCatalog(query, storeSlug)),
    getStore: (storeSlug) => {
      const store = findMockStore(storeSlug);
      const appearance = appearanceOverrides.get(storeSlug);
      return respond(store ? { ...store, appearance: appearance ?? store.appearance } : null);
    },
    listStoreProducts: (storeSlug, query) => {
      const store = findMockStore(storeSlug);
      return respond(store ? queryMockStoreProducts(store, query) : []);
    },
    getProductPage: (storeSlug, productSlug) => respond(getMockProductPage(storeSlug, productSlug) ?? null),
    priceStoreCarts: (cartLines) => respond(buildMockStoreCarts(cartLines)),
    updateStoreAppearance: (storeSlug, appearance) => {
      appearanceOverrides.set(storeSlug, appearance);
      return respond(appearance);
    },
  };
}
