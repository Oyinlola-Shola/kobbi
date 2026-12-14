import type { MinorCurrencyAmount } from "@kobbi/shared-types";

export type DashboardOrderItem = {
  productId: string;
  storeSlug: string;
  productSlug: string;
  title: string;
  quantity: number;
  unitPrice: MinorCurrencyAmount;
};
