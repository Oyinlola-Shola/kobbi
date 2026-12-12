import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { CategoryPage } from "@/features/discovery/components/CategoryPage";
import { loadCategoryPage } from "@/services/cachedCatalog";
import { listPrerenderedCategoryParameters } from "@/services/prerenderParameters";

export function generateStaticParams() {
  return listPrerenderedCategoryParameters();
}

export async function generateMetadata({ params }: PageProps<"/categories/[categorySlug]">): Promise<Metadata> {
  const { categorySlug } = await params;
  return { title: (await loadCategoryPage(categorySlug))?.category.name ?? "Category not found" };
}

async function CategoryPageContent({ params }: { params: PageProps<"/categories/[categorySlug]">["params"] }) {
  const { categorySlug } = await params;
  const page = await loadCategoryPage(categorySlug);
  if (!page) {
    notFound();
  }
  return <CategoryPage page={page} />;
}

export default function CategoryDetailPage({ params }: PageProps<"/categories/[categorySlug]">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading category" />}>
      <CategoryPageContent params={params} />
    </Suspense>
  );
}
