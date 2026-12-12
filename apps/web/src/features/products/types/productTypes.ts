import type { MinorCurrencyAmount } from "@kobbi/api-contracts";

export type ProductSummary = {
  id: string;
  slug: string;
  title: string;
  imageUrl: string;
  storeSlug: string;
  storeName: string;
  categorySlug: string;
  price: MinorCurrencyAmount;
  compareAtPrice: MinorCurrencyAmount | null;
  discountLabel: string | null;
  rating: number | null;
  reviewCount: number | null;
  isSponsored: boolean;
  isInStock: boolean;
};

export type ProductReview = {
  reviewerName: string;
  rating: number;
  title: string | null;
  body: string;
  reviewedOn: string;
};

export type RatingDistribution = { stars: number; share: number }[];

export type ProductDetail = ProductSummary & {
  galleryImageUrls: string[];
  demandLabel: string | null;
  highlights: string[];
  description: string;
  reviews: ProductReview[];
  reviewMediaUrls: string[];
  ratingDistribution: RatingDistribution;
};
