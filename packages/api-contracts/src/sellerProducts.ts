import type { MinorCurrencyAmount } from "@kobbi/shared-types";

export type SellerProductDraftInput = {
  name: string;
  description: string;
  price: MinorCurrencyAmount;
  quantity: number;
  photoUrls: string[];
};

export type SellerProductDraft = SellerProductDraftInput & {
  id: string;
  storeSlug: string;
  status: "draft";
};

export type SellerProductsApi = {
  listDrafts: (storeSlug: string) => Promise<SellerProductDraft[]>;
  createDraft: (storeSlug: string, input: SellerProductDraftInput) => Promise<SellerProductDraft>;
  updateDraft: (storeSlug: string, id: string, input: SellerProductDraftInput) => Promise<SellerProductDraft>;
};
