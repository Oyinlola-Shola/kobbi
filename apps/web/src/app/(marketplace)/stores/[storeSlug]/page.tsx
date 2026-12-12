import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { listMockProductsForStore } from "@/features/products/api/getMockProducts";
import { findMockStore, listMockStores } from "@/features/stores/api/getMockStores";
import { StorePage } from "@/features/stores/components/StorePage";

export function generateStaticParams() {
  return listMockStores().map((store) => ({ storeSlug: store.slug }));
}

export async function generateMetadata({ params }: PageProps<"/stores/[storeSlug]">): Promise<Metadata> {
  const { storeSlug } = await params;
  return { title: findMockStore(storeSlug)?.name ?? "Store not found" };
}

export default async function StoreDetailPage({ params }: PageProps<"/stores/[storeSlug]">) {
  const { storeSlug } = await params;
  const store = findMockStore(storeSlug);
  if (!store) {
    notFound();
  }
  const shopAllImageUrl = listMockProductsForStore(store.slug)[0]?.imageUrl ?? store.coverImageUrl;
  return <StorePage store={store} shopAllImageUrl={shopAllImageUrl} />;
}
