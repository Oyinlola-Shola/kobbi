type ProductPathSource = { storeSlug: string; slug: string };

export function productPath(product: ProductPathSource): string {
  return `/${product.storeSlug}/${product.slug}`;
}
