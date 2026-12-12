import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getMockCategoryPage, listMockCategoryPageSlugs } from "@/features/discovery/api/getMockCategoryPage";
import { CategoryPage } from "@/features/discovery/components/CategoryPage";

export function generateStaticParams() {
  return listMockCategoryPageSlugs().map((categorySlug) => ({ categorySlug }));
}

export async function generateMetadata({ params }: PageProps<"/categories/[categorySlug]">): Promise<Metadata> {
  const { categorySlug } = await params;
  return { title: getMockCategoryPage(categorySlug)?.category.name ?? "Category not found" };
}

export default async function CategoryDetailPage({ params }: PageProps<"/categories/[categorySlug]">) {
  const { categorySlug } = await params;
  const page = getMockCategoryPage(categorySlug);
  if (!page) {
    notFound();
  }
  return <CategoryPage page={page} />;
}
