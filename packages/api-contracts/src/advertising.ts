import type { MinorCurrencyAmount, UuidString } from "@kobbi/shared-types";
import type { ProductSummary } from "./catalog";

export type AdvertisingCampaign = {
  id: UuidString;
  storeId: UuidString;
  productId: UuidString;
  name: string;
  budget: MinorCurrencyAmount;
  fundedMinor: number;
  spentMinor: number;
  status: "pending" | "approved" | "rejected" | "paused";
  reviewReason: string | null;
};

export type SponsoredPlacement = {
  product: ProductSummary & { isSponsored: true };
  token: string;
};

export type AdvertisingEventInput = { token: string; type: "impression" | "click" };

export const advertisingEndpoints = {
  campaigns: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/advertising/campaigns`,
  checkout: (storeId: string, campaignId: string) => `/stores/${encodeURIComponent(storeId)}/advertising/campaigns/${encodeURIComponent(campaignId)}/checkout`,
  resume: (storeId: string, campaignId: string) => `/stores/${encodeURIComponent(storeId)}/advertising/campaigns/${encodeURIComponent(campaignId)}/resume`,
  fund: (storeId: string, campaignId: string) => `/stores/${encodeURIComponent(storeId)}/advertising/campaigns/${encodeURIComponent(campaignId)}/fund`,
  events: "/advertising/events",
} as const;

export type AdvertisingCheckout = {
  id: UuidString;
  status: "initializing" | "pending" | "paid" | "expired";
  amountMinor: number;
  currency: "NGN" | "USD";
  checkoutUrl: string | null;
};
