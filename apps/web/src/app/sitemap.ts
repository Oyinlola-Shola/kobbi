import type { MetadataRoute } from "next";
import { categoryPath, productPath, siteUrl, storePath } from "@/features/seo/metadata";
import { loadCatalogIndex } from "@/services/catalogIndex";

export const revalidate = 3600;

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const index = await loadCatalogIndex();
  const paths = new Set([
    "/", "/deals", "/about", "/about/escrow", "/about/trust", "/help",
    ...index.categorySlugs.map(categoryPath),
    ...index.storeSlugs.map(storePath),
    ...index.products.map((product) => productPath(product.storeSlug, product.productSlug)),
  ]);
  if (paths.size > 50000) {
    throw new Error("The public catalogue exceeds a single sitemap's 50,000 URL limit. Configure sitemap sharding before publishing it.");
  }
  return [...paths].map((path) => ({ url: siteUrl(path) }));
}
