import type { ProductSummary } from "../types/marketplaceHomeTypes";
import { mockProductImageUrl } from "./mockImageUrls";

type MockProductInput = {
  key: string;
  imagePath: string;
  title: string;
  storeName: string;
  priceMinor: number;
  compareAtMinor?: number;
  discountLabel?: string;
  rating: number;
  reviewCount: number;
  isSponsored?: boolean;
};

const mockCurrency = "NGN";

export function createMockProduct(input: MockProductInput): ProductSummary {
  return {
    id: `mock-${input.key}`,
    slug: input.key,
    title: input.title,
    imageUrl: mockProductImageUrl(input.imagePath),
    storeName: input.storeName,
    price: { amountMinor: input.priceMinor, currency: mockCurrency },
    compareAtPrice: input.compareAtMinor ? { amountMinor: input.compareAtMinor, currency: mockCurrency } : null,
    discountLabel: input.discountLabel ?? null,
    rating: input.rating,
    reviewCount: input.reviewCount,
    isSponsored: input.isSponsored ?? false,
  };
}
