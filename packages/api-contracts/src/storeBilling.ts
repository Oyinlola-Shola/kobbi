import type { UuidString } from "@kobbi/shared-types";

export type StoreOpeningPayment = {
  id: UuidString;
  status: "initializing" | "pending" | "paid" | "expired";
  amountMinor: number;
  currency: "NGN";
  checkoutUrl: string | null;
  paidAt: string | null;
};

export const storeBillingEndpoints = {
  openingPayment: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/opening-payment`,
} as const;

export type StoreSubscription = {
  id: UuidString;
  status: "initializing" | "pending" | "active" | "past_due" | "unpaid" | "canceled" | "paused";
  amountMinor: number;
  currency: "USD";
  checkoutUrl: string | null;
  periodEnd: string | null;
  cancelAtPeriodEnd: boolean;
};

export type StoreBillingPortalRequest = { password: string; code?: string | null };
export type StoreBillingPortal = { url: string };

export const storeSubscriptionEndpoints = {
  subscription: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/subscription`,
  portal: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/subscription/portal`,
} as const;
