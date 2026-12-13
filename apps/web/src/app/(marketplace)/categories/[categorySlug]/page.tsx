import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { CategoryPage } from "@/features/discovery/components/CategoryPage";
import { categoryMetadata, missingMetadata } from "@/features/seo/metadata";
import { CategoryStructuredData } from "@/features/seo/StructuredData";
import { loadCategoryPage } from "@/services/cachedCatalog";
import { listPrerenderedCategoryParameters } from "@/services/prerenderParameters";

export function generateStaticParams() {
  return listPrerenderedCategoryParameters();
}

export async function generateMetadata({ params }: PageProps<"/categories/[categorySlug]">): Promise<Metadata> {
  const { categorySlug } = await params;
  const page = await loadCategoryPage(categorySlug);
  return page ? categoryMetadata(page) : missingMetadata;
}

async function CategoryPageContent({ params }: { params: PageProps<"/categories/[categorySlug]">["params"] }) {
  const { categorySlug } = await params;
  const page = await loadCategoryPage(categorySlug);
  if (!page) {
    notFound();
  }
  return <><CategoryStructuredData name={page.category.name} slug={page.category.slug} /><CategoryPage page={page} /></>;
}

export default function CategoryDetailPage({ params }: PageProps<"/categories/[categorySlug]">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading category" />}>
      <CategoryPageContent params={params} />
    </Suspense>
  );
}
