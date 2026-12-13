import type { ProductPageData, StoreProfile } from "@kobbi/api-contracts";
import { categoryPath, imageUrl, productPath, siteUrl, storePath } from "./metadata";

type Breadcrumb = { name: string; path: string };

function JsonLd({ value }: { value: object }) {
  return <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(value).replace(/</g, "\\u003c") }} />;
}

function Breadcrumbs({ items }: { items: Breadcrumb[] }) {
  return <JsonLd value={{
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: items.map((item, index) => ({ "@type": "ListItem", position: index + 1, name: item.name, item: siteUrl(item.path) })),
  }} />;
}

export function StoreStructuredData({ store }: { store: StoreProfile }) {
  return <>
    <Breadcrumbs items={[{ name: "Home", path: "/" }, { name: store.name, path: storePath(store.slug) }]} />
    <JsonLd value={{ "@context": "https://schema.org", "@type": "OnlineStore", name: store.name, description: store.tagline, image: imageUrl(store.coverImageUrl), url: siteUrl(storePath(store.slug)) }} />
  </>;
}

export function ProductStructuredData({ page }: { page: ProductPageData }) {
  const { product, store } = page;
  const decimalPlaces = new Intl.NumberFormat("en", { style: "currency", currency: product.price.currency }).formatToParts(0).find((part) => part.type === "fraction")?.value.length ?? 0;
  return <>
    <Breadcrumbs items={[{ name: "Home", path: "/" }, { name: store.name, path: storePath(store.slug) }, { name: product.title, path: productPath(store.slug, product.slug) }]} />
    <JsonLd value={{
      "@context": "https://schema.org",
      "@type": "Product",
      name: product.title,
      description: product.description,
      image: [...new Set([product.imageUrl, ...product.galleryImageUrls])].map(imageUrl),
      url: siteUrl(productPath(store.slug, product.slug)),
      sku: product.id,
      offers: {
        "@type": "Offer",
        url: siteUrl(productPath(store.slug, product.slug)),
        price: (product.price.amountMinor / 10 ** decimalPlaces).toFixed(decimalPlaces),
        priceCurrency: product.price.currency,
        availability: `https://schema.org/${product.isInStock ? "InStock" : "OutOfStock"}`,
        seller: { "@type": "Organization", name: store.name, url: siteUrl(storePath(store.slug)) },
      },
      ...(product.rating !== null && product.reviewCount !== null && product.reviewCount > 0 ? {
        aggregateRating: { "@type": "AggregateRating", ratingValue: product.rating, reviewCount: product.reviewCount },
      } : {}),
    }} />
  </>;
}

export function CategoryStructuredData({ name, slug }: { name: string; slug: string }) {
  return <Breadcrumbs items={[{ name: "Home", path: "/" }, { name, path: categoryPath(slug) }]} />;
}
