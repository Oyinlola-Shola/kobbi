"use client";

import type { ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import Link from "next/link";
import { useCatalogQuery } from "@/hooks/useCatalogQuery";
import { catalogApi } from "@/services/catalogApi";
import { useResolvedStoreAppearance } from "../api/mockStoreAppearanceStore";
import { buildStoreThemeStyle, resolveStoreTheme } from "../api/storeThemeStyle";
import { StoreCatalog } from "./StoreCatalog";
import { StoreHeader } from "./StoreHeader";
import styles from "./StorePage.module.css";

type StoreThemeFrameProps = {
  store: StoreProfile;
  initialProducts: ProductSummary[];
  previewAppearance?: StoreAppearance;
};

export function StoreThemeFrame({ store, initialProducts, previewAppearance }: StoreThemeFrameProps) {
  const savedAppearance = useResolvedStoreAppearance(store.slug, store.appearance);
  const appearance = previewAppearance ?? savedAppearance;
  const theme = resolveStoreTheme(appearance);
  const isPreview = previewAppearance !== undefined;
  const { data: canCustomize } = useCatalogQuery(isPreview ? null : `can-customize|${store.slug}`, () => catalogApi.getEditableStoreAppearance(store.slug).then(() => true), false);
  return (
    <main className={`${styles.storeFrame} ${isPreview ? styles.previewFrame : ""}`} style={buildStoreThemeStyle(appearance)} data-store-template={theme.key}>
      <StoreHeader store={store} theme={theme} />
      <StoreCatalog store={store} initialProducts={initialProducts} productCardStyle={theme.productCardStyle} />
      {isPreview || !canCustomize ? null : (
        <p className={styles.ownerNote}>
          You own this store. <Link href={`/seller/stores/${store.slug}/appearance`}>Customize how it looks</Link>
        </p>
      )}
    </main>
  );
}
