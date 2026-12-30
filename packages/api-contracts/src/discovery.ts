import type { SponsoredPlacement } from "./advertising";
import type { MinorCurrencyAmount } from "@kobbi/shared-types";
import type { MarketplaceCategory, ProductDetail, ProductSummary, StoreSummary } from "./catalog";

export type HeroSlide = {
  id: string;
  headline: string;
  supportingText: string;
  imageUrl: string;
  callToActionLabel: string;
  callToActionHref: string;
  callToActionTone: "brand" | "glass";
};

export type StoreWithPreviewProducts = { store: StoreSummary; previewProducts: ProductSummary[] };

export type CategoryProductGroup = { categorySlug: string; categoryName: string; featuredImageUrl: string; products: ProductSummary[] };

export type CategoryStoreRail = { categorySlug: string; categoryName: string; stores: StoreWithPreviewProducts[] };

export type SpotlightGroup = { curationSlug: string; curationHref: string; curationTitle: string; curationImageUrl: string; products: ProductSummary[] };

export type CuratedCollection = { slug: string; href: string; title: string; description: string; imageUrl: string; thumbnailUrls: string[] };

export type DiscoverHeadlineImage = { imageUrl: string; description: string };

export type MarketplaceHome = {
  sponsored?: SponsoredPlacement[];
  heroSlides: HeroSlide[];
  trendingStores: StoreWithPreviewProducts[];
  categoryProductGroups: CategoryProductGroup[];
  categoryStoreRail: CategoryStoreRail | null;
  spotlightGroups: SpotlightGroup[];
  discoverHeadlineImages: DiscoverHeadlineImage[];
  curatedCollections: CuratedCollection[];
};

export type CategoryLinkTile = { title: string; description: string | null; imageUrl: string | null; href: string };

export type CategoryPageData = {
  category: MarketplaceCategory;
  subcategoryPills: CategoryLinkTile[];
  editorialTiles: CategoryLinkTile[];
  topRatedProducts: ProductSummary[];
  newThisWeekProducts: ProductSummary[];
  collectionTiles: CategoryLinkTile[];
  spotlightStore: StoreWithPreviewProducts | null;
  bestsellerProducts: ProductSummary[];
  curationTiles: CategoryLinkTile[];
};

export type ProductPageData = {
  product: ProductDetail;
  store: StoreSummary;
  recommendations: ProductSummary[];
  categoryName: string;
  categoryHref: string;
  categoryTileColor: string;
  categoryPreviewProducts: ProductSummary[];
};

export type SearchSuggestion = { kind: "category" | "store" | "product"; label: string; secondaryLabel: string; href: string; imageUrl: string | null };

export type StoreCartLine = { product: ProductSummary; quantity: number; lineTotal: MinorCurrencyAmount };

export type StoreCart = { store: StoreSummary; lines: StoreCartLine[]; itemCount: number; subtotal: MinorCurrencyAmount };
