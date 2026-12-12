"use client";

import type { MarketplaceCategory, ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import { errorKindForStatusCode } from "@/components/errors/errorCatalog";
import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { useCatalogQuery } from "@/hooks/useCatalogQuery";
import { catalogApi } from "@/services/catalogApi";
import { StoreAppearanceForm } from "./StoreAppearanceForm";

type StoreAppearanceEditorProps = {
  store: StoreProfile;
  products: ProductSummary[];
  categories: MarketplaceCategory[];
};

function readHttpStatusCode(error: unknown): number | undefined {
  return typeof error === "object" && error !== null && "httpStatusCode" in error && typeof error.httpStatusCode === "number" ? error.httpStatusCode : undefined;
}

export function StoreAppearanceEditor({ store, products, categories }: StoreAppearanceEditorProps) {
  const { data: editableAppearance, isLoading, error } = useCatalogQuery<StoreAppearance | null>(`editable-appearance|${store.slug}`, () => catalogApi.getEditableStoreAppearance(store.slug), null);
  if (isLoading) {
    return <PageSkeleton label="Checking your access to this store" />;
  }
  if (!editableAppearance) {
    return <ErrorScreen kind={errorKindForStatusCode(readHttpStatusCode(error) ?? 403)} />;
  }
  return <StoreAppearanceForm store={store} products={products} categories={categories} publishedAppearance={editableAppearance} />;
}
