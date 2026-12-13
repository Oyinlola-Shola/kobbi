import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { StorePage } from "@/features/stores/components/StorePage";
import { missingMetadata, storeMetadata } from "@/features/seo/metadata";
import { StoreStructuredData } from "@/features/seo/StructuredData";
import { loadStore, loadStoreProducts } from "@/services/cachedCatalog";
import { listPrerenderedStoreParameters } from "@/services/prerenderParameters";

export function generateStaticParams() {
  return listPrerenderedStoreParameters();
}

export async function generateMetadata({ params }: PageProps<"/stores/[storeSlug]">): Promise<Metadata> {
  const { storeSlug } = await params;
  const store = await loadStore(storeSlug);
  return store ? storeMetadata(store) : missingMetadata;
}

async function StorePageContent({ params }: { params: PageProps<"/stores/[storeSlug]">["params"] }) {
  const { storeSlug } = await params;
  const store = await loadStore(storeSlug);
  if (!store) {
    notFound();
  }
  return <><StoreStructuredData store={store} /><StorePage store={store} initialProducts={await loadStoreProducts(store.slug)} /></>;
}

export default function StoreDetailPage({ params }: PageProps<"/stores/[storeSlug]">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading store" />}>
      <StorePageContent params={params} />
    </Suspense>
  );
}
