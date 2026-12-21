import type { UuidString } from "@kobbi/shared-types";

export type CreateProductReviewRequest = { rating: number; body: string };

export type ProductReviewResponse = {
  id: UuidString;
  productId: UuidString;
  rating: number;
  body: string;
  createdAt: string;
  verifiedPurchase: true;
};

export const productReviewEndpoints = {
  list: (productId: UuidString) => "/products/" + encodeURIComponent(productId) + "/reviews",
};
