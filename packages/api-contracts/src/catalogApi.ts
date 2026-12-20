import type { MarketplaceCategory, ProductSummary, StoreAppearance, StoreProfile } from "./catalog";
import type { CategoryPageData, MarketplaceHome, ProductPageData, SearchSuggestion, StoreCart } from "./discovery";

export type CategoryNavigationItem = { id: string; parentId: string | null; name: string; slug: string; href: string };

export type StoreProductSortOrder = "featured" | "newest" | "priceAscending" | "priceDescending";

export type StoreProductQuery = {
  collectionSlug: string | null;
  isOnSaleOnly: boolean;
  isInStockOnly: boolean;
  maximumPriceMinor: number | null;
  sortOrder: StoreProductSortOrder;
};

export type CartLineInput = { productIdentifier: string; quantity: number };

export const catalogEndpoints = {
  catalogIndex: () => "/discovery/index",
  marketplaceCategories: () => "/discovery/categories",
  homeFeed: () => "/discovery/home",
  categoryPage: (categorySlug: string) => `/discovery/categories/${encodeURIComponent(categorySlug)}`,
  deals: () => "/discovery/deals",
  searchSuggestions: (query: string, storeSlug: string | null) => `/search/suggestions?${new URLSearchParams({ q: query, ...(storeSlug ? { store: storeSlug } : {}) })}`,
  store: (storeSlug: string) => `/stores/${encodeURIComponent(storeSlug)}`,
  storeProducts: (storeSlug: string, query: StoreProductQuery) =>
    `/stores/${encodeURIComponent(storeSlug)}/products?${new URLSearchParams({
      sort: query.sortOrder,
      ...(query.collectionSlug ? { collection: query.collectionSlug } : {}),
      ...(query.isOnSaleOnly ? { on_sale: "1" } : {}),
      ...(query.isInStockOnly ? { in_stock: "1" } : {}),
      ...(query.maximumPriceMinor !== null ? { max_price_minor: String(query.maximumPriceMinor) } : {}),
    })}`,
  productPage: (storeSlug: string, productSlug: string) => `/stores/${encodeURIComponent(storeSlug)}/products/${encodeURIComponent(productSlug)}`,
  storeCarts: () => "/carts",
  storeAppearance: (storeSlug: string) => `/seller/stores/${encodeURIComponent(storeSlug)}/appearance`,
} as const;

export type KobbiCatalogApi = {
  listMarketplaceCategories: () => Promise<MarketplaceCategory[]>;
  getHomeFeed: () => Promise<MarketplaceHome>;
  getCategoryPage: (categorySlug: string) => Promise<CategoryPageData | null>;
  listDeals: () => Promise<ProductSummary[]>;
  searchSuggestions: (query: string, storeSlug: string | null) => Promise<SearchSuggestion[]>;
  getStore: (storeSlug: string) => Promise<StoreProfile | null>;
  listStoreProducts: (storeSlug: string, query: StoreProductQuery) => Promise<ProductSummary[]>;
  getProductPage: (storeSlug: string, productSlug: string) => Promise<ProductPageData | null>;
  priceStoreCarts: (cartLines: CartLineInput[]) => Promise<StoreCart[]>;
  getEditableStoreAppearance: (storeSlug: string) => Promise<StoreAppearance>;
  updateStoreAppearance: (storeSlug: string, appearance: StoreAppearance) => Promise<StoreAppearance>;
};
