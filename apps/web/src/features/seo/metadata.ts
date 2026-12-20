import type { Metadata } from "next";
import type { CategoryPageData, ProductPageData, StoreProfile } from "@kobbi/api-contracts";
import { readSiteOrigin } from "@/config/siteConfiguration";

export const marketplaceDescription = "Discover and buy products from independent stores on Kobbi, the marketplace for finding something special.";

export function siteUrl(path: string): string {
  return new URL(path, readSiteOrigin()).toString();
}

export function imageUrl(value: string): string {
  if (!value.trim()) {
    return siteUrl("/opengraph-image");
  }
  const url = new URL(value, readSiteOrigin());
  if (url.protocol !== "https:" && url.protocol !== "http:") {
    throw new Error("Catalogue preview images must use HTTP or HTTPS.");
  }
  return url.toString();
}

function description(value: string): string {
  const text = value.replace(/\s+/g, " ").trim();
  return text.length > 160 ? `${text.slice(0, 157).trimEnd()}...` : text;
}

export function pageMetadata(title: string, summary: string, path: string, image: string): Metadata {
  const fullTitle = `${title} | Kobbi`;
  const canonical = siteUrl(path);
  const preview = imageUrl(image);
  const text = description(summary);
  return {
    title,
    description: text,
    alternates: { canonical },
    openGraph: { type: "website", siteName: "Kobbi", title: fullTitle, description: text, url: canonical, images: [{ url: preview, alt: title }] },
    twitter: { card: "summary_large_image", title: fullTitle, description: text, images: [{ url: preview, alt: title }] },
  };
}

export function storePath(slug: string): string {
  return `/stores/${encodeURIComponent(slug)}`;
}

export function productPath(storeSlug: string, productSlug: string): string {
  return `/${encodeURIComponent(storeSlug)}/${encodeURIComponent(productSlug)}`;
}

export function categoryPath(slug: string): string {
  return `/categories/${encodeURIComponent(slug)}`;
}

export function storeMetadata(store: StoreProfile): Metadata {
  return pageMetadata(store.name, `${store.tagline} Explore ${store.name} on Kobbi.`, storePath(store.slug), `${storePath(store.slug)}/opengraph-image`);
}

export function productMetadata({ product, store }: ProductPageData): Metadata {
  return pageMetadata(`${product.title} | ${store.name}`, product.description || `Discover ${product.title} from ${store.name} on Kobbi.`, productPath(store.slug, product.slug), `${productPath(store.slug, product.slug)}/opengraph-image`);
}

export function categoryMetadata({ category }: CategoryPageData): Metadata {
  return pageMetadata(category.name, `Explore ${category.name} from independent stores on Kobbi. Discover products and find something special.`, categoryPath(category.slug), category.thumbnailUrl ?? "");
}

export const missingMetadata: Metadata = { title: "Not found", robots: { index: false, follow: false } };
