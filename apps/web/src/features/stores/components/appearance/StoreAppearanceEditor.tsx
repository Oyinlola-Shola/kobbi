"use client";

import type { MarketplaceCategory, ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import { errorKindForStatusCode } from "@/components/errors/errorCatalog";
import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { useCatalogQuery } from "@/hooks/useCatalogQuery";
import { catalogApi } from "@/services/catalogApi";
import { SignInPrompt } from "@/features/authentication/components/SignInPrompt";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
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
  const { authenticatedUserState } = useAuthenticatedUser();
  const userId = authenticatedUserState.status === "signedIn" ? authenticatedUserState.user.id : null;
  const { data: editableAppearance, isLoading, error } = useCatalogQuery<StoreAppearance | null>(userId ? `editable-appearance|${store.slug}|${userId}` : null, () => catalogApi.getEditableStoreAppearance(store.slug), null);
  if (authenticatedUserState.status === "checking" || isLoading) {
    return <PageSkeleton label="Checking your access to this store" />;
  }
  if (authenticatedUserState.status === "signedOut") {
    return <SignInPrompt title="Sign in to customize your store" body="Only the store owner can change its appearance." returnPath={`/seller/stores/${store.slug}/appearance`} />;
  }
  if (authenticatedUserState.status === "failed") {
    return <ErrorScreen kind="503" />;
  }
  if (!editableAppearance) {
    return <ErrorScreen kind={errorKindForStatusCode(readHttpStatusCode(error) ?? 403)} />;
  }
  return <StoreAppearanceForm store={store} products={products} categories={categories} publishedAppearance={editableAppearance} />;
}
