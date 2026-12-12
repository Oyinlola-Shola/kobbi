import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { listAllMockProducts } from "@/features/products/api/getMockProducts";
import { getMockProductPage } from "@/features/products/api/getMockProductPage";
import { ProductPage } from "@/features/products/components/ProductPage";

export function generateStaticParams() {
  return listAllMockProducts().map((product) => ({ productSlug: product.slug }));
}

export async function generateMetadata({ params }: PageProps<"/products/[productSlug]">): Promise<Metadata> {
  const { productSlug } = await params;
  const page = getMockProductPage(productSlug);
  return { title: page ? `${page.product.title} | ${page.store.name}` : "Product not found" };
}

export default async function ProductDetailPage({ params }: PageProps<"/products/[productSlug]">) {
  const { productSlug } = await params;
  const page = getMockProductPage(productSlug);
  if (!page) {
    notFound();
  }
  return <ProductPage page={page} />;
}
