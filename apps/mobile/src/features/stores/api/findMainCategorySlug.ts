import type { ProductSummary } from '@kobbi/api-contracts';

export function findMainCategorySlug(products: ProductSummary[]): string | null {
  const productCountByCategory = new Map<string, number>();
  for (const product of products) {
    if (product.categorySlug === null) continue;
    productCountByCategory.set(product.categorySlug, (productCountByCategory.get(product.categorySlug) ?? 0) + 1);
  }
  let mainCategorySlug: string | null = null;
  let mainCategoryProductCount = 0;
  for (const [categorySlug, productCount] of productCountByCategory) {
    if (productCount > mainCategoryProductCount) {
      mainCategorySlug = categorySlug;
      mainCategoryProductCount = productCount;
    }
  }
  return mainCategorySlug;
}
