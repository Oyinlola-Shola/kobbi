import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { StoreAppearanceEditor } from "@/features/stores/components/appearance/StoreAppearanceEditor";
import { loadStore, loadStoreProducts } from "@/services/cachedCatalog";
import { listPrerenderedStoreParameters } from "@/services/prerenderParameters";

export const metadata: Metadata = { title: "Store appearance", robots: { index: false, follow: false } };

export function generateStaticParams() {
  return listPrerenderedStoreParameters();
}

async function StoreAppearanceContent({ params }: { params: PageProps<"/seller/stores/[storeSlug]/appearance">["params"] }) {
  const { storeSlug } = await params;
  const store = await loadStore(storeSlug);
  if (!store) {
    notFound();
  }
  return <StoreAppearanceEditor store={store} products={await loadStoreProducts(store.slug)} />;
}

export default function StoreAppearancePage({ params }: PageProps<"/seller/stores/[storeSlug]/appearance">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading store appearance" />}>
      <StoreAppearanceContent params={params} />
    </Suspense>
  );
}
