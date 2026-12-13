export type CatalogIndex = {
  storeSlugs: string[];
  products: { storeSlug: string; productSlug: string }[];
  categorySlugs: string[];
};

export function isCatalogIndex(value: unknown): value is CatalogIndex {
  if (typeof value !== "object" || value === null) {
    return false;
  }
  return "storeSlugs" in value && Array.isArray(value.storeSlugs) && value.storeSlugs.every(isSlug)
    && "categorySlugs" in value && Array.isArray(value.categorySlugs) && value.categorySlugs.every(isSlug)
    && "products" in value && Array.isArray(value.products) && value.products.every((product) =>
      typeof product === "object" && product !== null
      && "storeSlug" in product && isSlug(product.storeSlug)
      && "productSlug" in product && isSlug(product.productSlug));
}

function isSlug(value: unknown): value is string {
  return typeof value === "string" && value.trim().length > 0;
}
