import type { MinorCurrencyAmount } from "@kobbi/shared-types";

export type ProductSummary = {
  id: string;
  slug: string;
  title: string;
  imageUrl: string;
  storeSlug: string;
  storeName: string;
  categorySlug: string | null;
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

export type StoreWordmarkStyle = "serif" | "spacedCapitals" | "heavy" | "script" | "light";

export type StoreThemeTemplateKey = "classic" | "editorial" | "bold" | "minimal" | "playful";

export type StoreColorThemeKey =
  | "blush" | "rosewater" | "peony" | "lavender" | "plum" | "coral"
  | "sage" | "forest" | "mint" | "emerald" | "olive"
  | "ocean" | "denim" | "sky" | "midnight"
  | "terracotta" | "sand" | "citrus" | "sunflower" | "charcoal";

export type StoreAppearance = {
  themeTemplate: StoreThemeTemplateKey;
  colorTheme: StoreColorThemeKey;
};

export type StoreCollection = {
  slug: string;
  name: string;
  imageUrl: string;
  productCategoryFolders: string[];
};

export type StoreSummary = {
  slug: string;
  name: string;
  tagline: string;
  coverImageUrl: string;
  cardColor: string;
  pageColor: string;
  glassColor: string;
  wordmarkStyle: StoreWordmarkStyle;
  rating: number | null;
  reviewCount: number | null;
  appearance: StoreAppearance;
};

export type StoreProfile = StoreSummary & {
  bannerImageUrl: string;
  collections: StoreCollection[];
};

export type MarketplaceCategory = {
  id?: string;
  parentId?: string | null;
  slug: string;
  name: string;
  thumbnailUrl: string | null;
  href: string;
  isCampaign: boolean;
  tileColor: string | null;
};
