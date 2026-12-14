import type { KobbiCatalogApi, StoreAppearance } from "@kobbi/api-contracts";
import { mockSignedInSellerStoreSlugs } from "./constants";
import { MockCatalogAccessError } from "./errors";
import { mockMarketplaceCategories } from "./categories";
import { getMockCategoryPage } from "./categoryPage";
import { marketplaceHomeMock } from "./homeFeed";
import { getMockProductPage } from "./productPage";
import { listAllMockProducts } from "./products";
import { searchMockCatalog } from "./search";
import { buildMockStoreCarts } from "./storeCarts";
import { findMockStore, queryMockStoreProducts } from "./storeQueries";

function respond<ResponseData>(responseData: ResponseData): Promise<ResponseData> {
  return Promise.resolve(responseData);
}

export function createMockCatalogApi(
  appearanceOverrides: Map<string, StoreAppearance> = new Map(),
  readOwnedStoreSlugs: () => readonly string[] = () => mockSignedInSellerStoreSlugs,
): KobbiCatalogApi {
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
    getEditableStoreAppearance: (storeSlug) => {
      const store = findMockStore(storeSlug);
      if (!store || !readOwnedStoreSlugs().includes(storeSlug)) {
        return Promise.reject(new MockCatalogAccessError(403));
      }
      return respond(appearanceOverrides.get(storeSlug) ?? store.appearance);
    },
    updateStoreAppearance: (storeSlug, appearance) => {
      if (!findMockStore(storeSlug) || !readOwnedStoreSlugs().includes(storeSlug)) {
        return Promise.reject(new MockCatalogAccessError(403));
      }
      appearanceOverrides.set(storeSlug, appearance);
      return respond(appearance);
    },
  };
}
