import type { MinorCurrencyAmount } from "@kobbi/api-contracts";

export type MarketplaceCategory = {
  slug: string;
  name: string;
  thumbnailUrl: string;
  href: string;
  isCampaign: boolean;
};

export type HeroSlide = {
  id: string;
  headline: string;
  supportingText: string;
  imageUrl: string;
  callToActionLabel: string;
  callToActionHref: string;
};

export type StoreSummary = {
  slug: string;
  name: string;
  coverImageUrl: string;
  accentColor: string;
  rating: number | null;
  reviewCount: number | null;
};

export type ProductSummary = {
  id: string;
  slug: string;
  title: string;
  imageUrl: string;
  storeName: string;
  price: MinorCurrencyAmount;
  compareAtPrice: MinorCurrencyAmount | null;
  discountLabel: string | null;
  rating: number | null;
  reviewCount: number | null;
  isSponsored: boolean;
};

export type StoreWithPreviewProducts = {
  store: StoreSummary;
  previewProducts: ProductSummary[];
};

export type CategoryProductGroup = {
  categorySlug: string;
  categoryName: string;
  featuredImageUrl: string;
  products: ProductSummary[];
};

export type CategoryStoreRail = {
  categorySlug: string;
  categoryName: string;
  stores: StoreWithPreviewProducts[];
};

export type SpotlightGroup = {
  curationSlug: string;
  curationTitle: string;
  curationImageUrl: string;
  products: ProductSummary[];
};

export type CuratedCollection = {
  slug: string;
  title: string;
  description: string;
  imageUrl: string;
  thumbnailUrls: string[];
};

export type StoreCartSummary = {
  store: StoreSummary;
  subtotal: MinorCurrencyAmount;
  itemCount: number;
  items: ProductSummary[];
};

export type DiscoverHeadlineImage = {
  imageUrl: string;
  description: string;
};

export type MarketplaceHome = {
  heroSlides: HeroSlide[];
  storeCarts: StoreCartSummary[];
  trendingStores: StoreWithPreviewProducts[];
  categoryProductGroups: CategoryProductGroup[];
  categoryStoreRail: CategoryStoreRail;
  spotlightGroups: SpotlightGroup[];
  discoverHeadlineImages: DiscoverHeadlineImage[];
  curatedCollections: CuratedCollection[];
};
