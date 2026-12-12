import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageSkeleton } from "@/components/ui/PageSkeleton";
import { getMockCategoryPage, listMockCategoryPageSlugs } from "@/features/discovery/api/getMockCategoryPage";
import { CategoryPage } from "@/features/discovery/components/CategoryPage";

export function generateStaticParams() {
  return listMockCategoryPageSlugs().map((categorySlug) => ({ categorySlug }));
}

export async function generateMetadata({ params }: PageProps<"/categories/[categorySlug]">): Promise<Metadata> {
  const { categorySlug } = await params;
  return { title: getMockCategoryPage(categorySlug)?.category.name ?? "Category not found" };
}

async function CategoryPageContent({ params }: { params: PageProps<"/categories/[categorySlug]">["params"] }) {
  const { categorySlug } = await params;
  const page = getMockCategoryPage(categorySlug);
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
