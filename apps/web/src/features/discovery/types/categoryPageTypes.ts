import type { ProductSummary } from "@/features/products/types/productTypes";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import type { MarketplaceCategory } from "./discoveryTypes";

export type CategoryLinkTile = {
  title: string;
  description: string | null;
  imageUrl: string;
  href: string;
};

export type CategoryPageData = {
  category: MarketplaceCategory;
  subcategoryPills: CategoryLinkTile[];
  editorialTiles: CategoryLinkTile[];
  topRatedProducts: ProductSummary[];
  newThisWeekProducts: ProductSummary[];
  collectionTiles: CategoryLinkTile[];
  spotlightStore: { store: StoreSummary; previewProducts: ProductSummary[] } | null;
  bestsellerProducts: ProductSummary[];
  curationTiles: CategoryLinkTile[];
};
