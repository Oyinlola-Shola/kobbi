import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { ProductPage } from "@/features/products/components/ProductPage";
import { missingMetadata, productMetadata } from "@/features/seo/metadata";
import { ProductStructuredData } from "@/features/seo/StructuredData";
import { loadProductPage } from "@/services/cachedCatalog";
import { listPrerenderedProductParameters } from "@/services/prerenderParameters";

export function generateStaticParams() {
  return listPrerenderedProductParameters();
}

export async function generateMetadata({ params }: PageProps<"/[storeSlug]/[productSlug]">): Promise<Metadata> {
  const { storeSlug, productSlug } = await params;
  const page = await loadProductPage(storeSlug, productSlug);
  return page ? productMetadata(page) : missingMetadata;
}

async function ProductPageContent({ params }: { params: PageProps<"/[storeSlug]/[productSlug]">["params"] }) {
  const { storeSlug, productSlug } = await params;
  const page = await loadProductPage(storeSlug, productSlug);
  if (!page) {
    notFound();
  }
  return <><ProductStructuredData page={page} /><ProductPage page={page} /></>;
}

export default function ProductDetailPage({ params }: PageProps<"/[storeSlug]/[productSlug]">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading product" />}>
      <ProductPageContent params={params} />
    </Suspense>
  );
}
