import type { ProductSummary, StoreProfile } from "@kobbi/api-contracts";
import { StoreThemeFrame } from "./StoreThemeFrame";

type StorePageProps = {
  store: StoreProfile;
  initialProducts: ProductSummary[];
};

export function StorePage({ store, initialProducts }: StorePageProps) {
  return <StoreThemeFrame store={store} initialProducts={initialProducts} />;
}
