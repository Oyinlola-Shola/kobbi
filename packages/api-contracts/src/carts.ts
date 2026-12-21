import type { MinorCurrencyAmount, UuidString } from "@kobbi/shared-types";

export type PersistentCartItem = {
  variantId: UuidString;
  productId: UuidString;
  name: string;
  quantity: number;
  unitPrice: MinorCurrencyAmount;
};

export type PersistentCart = {
  id: UuidString;
  storeId: UuidString;
  storeSlug: string;
  items: PersistentCartItem[];
};

export type SetCartItemRequest = { variantId: UuidString; quantity: number };

export const cartEndpoints = {
  list: () => "/carts",
  addItem: (storeId: UuidString) => "/carts/" + encodeURIComponent(storeId) + "/items",
  item: (storeId: UuidString, variantId: UuidString) =>
    "/carts/" + encodeURIComponent(storeId) + "/items/" + encodeURIComponent(variantId),
};
