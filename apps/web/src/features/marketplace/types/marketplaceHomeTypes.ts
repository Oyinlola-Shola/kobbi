import type { MinorCurrencyAmount } from "@kobbi/api-contracts";
import type { ProductSummary } from "@/features/products/types/productTypes";
import type { StoreSummary } from "@/features/stores/types/storeTypes";

export type HeroSlide = {
  id: string;
  headline: string;
  supportingText: string;
  imageUrl: string;
  callToActionLabel: string;
  callToActionHref: string;
  callToActionTone: "brand" | "glass";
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
  curationHref: string;
  curationTitle: string;
  curationImageUrl: string;
  products: ProductSummary[];
};

export type CuratedCollection = {
  slug: string;
  href: string;
  title: string;
  description: string;
  imageUrl: string;
  thumbnailUrls: string[];
};

export type StoreCartPreview = {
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
  trendingStores: StoreWithPreviewProducts[];
  categoryProductGroups: CategoryProductGroup[];
  categoryStoreRail: CategoryStoreRail;
  spotlightGroups: SpotlightGroup[];
  discoverHeadlineImages: DiscoverHeadlineImage[];
  curatedCollections: CuratedCollection[];
};
