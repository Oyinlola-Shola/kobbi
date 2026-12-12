"use client";

import type { ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import Link from "next/link";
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
  return (
    <main className={`${styles.storeFrame} ${isPreview ? styles.previewFrame : ""}`} style={buildStoreThemeStyle(store, appearance)} data-store-template={theme.key}>
      <StoreHeader store={store} theme={theme} />
      <StoreCatalog store={store} initialProducts={initialProducts} productCardStyle={theme.productCardStyle} />
      {isPreview ? null : (
        <p className={styles.ownerNote}>
          Run this store? <Link href={`/seller/stores/${store.slug}/appearance`}>Customize how it looks</Link>
        </p>
      )}
    </main>
  );
}
