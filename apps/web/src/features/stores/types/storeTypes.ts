export type StoreWordmarkStyle = "serif" | "spacedCapitals" | "heavy" | "script" | "light";

export type StoreCollection = {
  slug: string;
  name: string;
  imageUrl: string;
  productCategoryFolders: string[];
};

export type StoreSummary = {
  slug: string;
  name: string;
  coverImageUrl: string;
  cardColor: string;
  pageColor: string;
  glassColor: string;
  wordmarkStyle: StoreWordmarkStyle;
  rating: number | null;
  reviewCount: number | null;
};

export type StoreProfile = StoreSummary & {
  bannerImageUrl: string;
  collections: StoreCollection[];
};
