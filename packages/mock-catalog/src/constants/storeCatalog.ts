import type { StoreProductQuery } from "@kobbi/api-contracts";

export const mockSignedInSellerStoreSlugs = ["adire-atelier", "glow-lagos"];
export const defaultStoreProductQuery: StoreProductQuery = { collectionSlug: null, isOnSaleOnly: false, isInStockOnly: false, maximumPriceMinor: null, sortOrder: "featured" };
