import type { UuidString } from "@kobbi/shared-types";

export type StoreOpeningPayment = {
  id: UuidString;
  status: "initializing" | "pending" | "paid";
  amountMinor: number;
  currency: "NGN";
  checkoutUrl: string | null;
  paidAt: string | null;
};

export const storeBillingEndpoints = {
  openingPayment: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/opening-payment`,
} as const;
