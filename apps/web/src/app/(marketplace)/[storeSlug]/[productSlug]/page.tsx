import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { ProductPage } from "@/features/products/components/ProductPage";
import { loadProductPage } from "@/services/cachedCatalog";
import { listPrerenderedProductParameters } from "@/services/prerenderParameters";

export function generateStaticParams() {
  return listPrerenderedProductParameters();
}

export async function generateMetadata({ params }: PageProps<"/[storeSlug]/[productSlug]">): Promise<Metadata> {
  const { storeSlug, productSlug } = await params;
  const page = await loadProductPage(storeSlug, productSlug);
  return { title: page ? `${page.product.title} | ${page.store.name}` : "Product not found" };
}

async function ProductPageContent({ params }: { params: PageProps<"/[storeSlug]/[productSlug]">["params"] }) {
  const { storeSlug, productSlug } = await params;
  const page = await loadProductPage(storeSlug, productSlug);
  if (!page) {
    notFound();
  }
  return <ProductPage page={page} />;
}

export default function ProductDetailPage({ params }: PageProps<"/[storeSlug]/[productSlug]">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading product" />}>
      <ProductPageContent params={params} />
    </Suspense>
  );
}
