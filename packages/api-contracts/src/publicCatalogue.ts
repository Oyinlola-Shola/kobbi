import type { MinorCurrencyAmount } from "@kobbi/shared-types";
import type { ProductDetail, ProductSummary, StoreAppearance } from "./catalog";

export type PublicStoreCollection = {
  slug: string;
  name: string;
  description: string | null;
};

export type PublicStoreProfile = {
  slug: string;
  name: string;
  coverImageUrl: string | null;
  appearance: StoreAppearance | null;
  collections: PublicStoreCollection[];
};

export type PublicProductVariant = {
  id: string;
  name: string;
  isDefault: boolean;
  price: MinorCurrencyAmount;
  compareAtPrice: MinorCurrencyAmount | null;
  isInStock: boolean;
};

export type PublicProductPage = {
  product: ProductDetail & { variants: PublicProductVariant[] };
  store: PublicStoreProfile;
  recommendations: ProductSummary[];
  categorySlug: string | null;
  categoryName: string | null;
};

export type PublicStoreCart = {
  store: PublicStoreProfile;
  lines: { product: ProductSummary; quantity: number; lineTotal: MinorCurrencyAmount }[];
  itemCount: number;
  subtotal: MinorCurrencyAmount;
};
