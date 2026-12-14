"use client";

import type { ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import Link from "next/link";
import { useCatalogQuery } from "@/hooks/useCatalogQuery";
import { catalogApi } from "@/services/catalogApi";
import { KobbiApiRequestError } from "@/services/apiClient";
import { MockCatalogAccessError } from "@kobbi/mock-catalog";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { useResolvedStoreAppearance } from "../api/mockStoreAppearanceStore";
import { buildStoreThemeStyle, resolveStoreTheme } from "../utils/storeThemeStyle";
import { StoreCatalog } from "./StoreCatalog";
import { StoreHeader } from "./StoreHeader";
import { StoreMessageButton } from "./StoreMessageButton";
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
  const { authenticatedUserState } = useAuthenticatedUser();
  const userId = authenticatedUserState.status === "signedIn" ? authenticatedUserState.user.id : null;
  const customization = useCatalogQuery(isPreview || !userId ? null : `can-customize|${store.slug}|${userId}`, () => catalogApi.getEditableStoreAppearance(store.slug).then(() => true), false);
  const canCustomize = userId !== null && !customization.isLoading && customization.data;
  const accessDenied = customization.error instanceof MockCatalogAccessError ||
    (customization.error instanceof KobbiApiRequestError && [401, 403].includes(customization.error.httpStatusCode));
  return (
    <main className={`${styles.storeFrame} ${isPreview ? styles.previewFrame : ""}`} style={buildStoreThemeStyle(appearance)} data-store-template={theme.key}>
      <StoreHeader store={store} theme={theme} />
      {isPreview || canCustomize ? null : <StoreMessageButton storeSlug={store.slug} storeName={store.name} />}
      {!isPreview && customization.hasFailed && !accessDenied ? <p className={styles.ownerNote} role="alert">Store management access could not be checked. Please refresh and try again.</p> : null}
      <StoreCatalog store={store} initialProducts={initialProducts} productCardStyle={theme.productCardStyle} />
      {isPreview || !canCustomize ? null : (
        <p className={styles.ownerNote}>
          You own this store. <Link href={`/seller/stores/${store.slug}/appearance`}>Customize how it looks</Link>
        </p>
      )}
    </main>
  );
}
