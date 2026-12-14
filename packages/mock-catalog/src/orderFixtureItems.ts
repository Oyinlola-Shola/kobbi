import type { DashboardEntry, DashboardOrderItem, ProductSummary } from "@kobbi/api-contracts";
import { MissingOrderProductError } from "./errors";
import { findMockProduct } from "./products";

export function withOrderProduct(entry: DashboardEntry, product: ProductSummary | undefined, quantity = 1): DashboardEntry {
  if (!product) {
    throw new MissingOrderProductError(entry.id);
  }
  const item: DashboardOrderItem = {
    productId: product.id,
    productSlug: product.slug,
    storeSlug: product.storeSlug,
    title: product.title,
    quantity,
    unitPrice: product.price,
  };
  return {
    ...entry,
    title: product.title,
    subtitle: `${product.storeName} · ${quantity} ${quantity === 1 ? "item" : "items"}`,
    amount: { amountMinor: product.price.amountMinor * quantity, currency: product.price.currency },
    orderItems: [item],
  };
}

export function withNamedOrderProduct(entry: DashboardEntry, productIdentifier: string | undefined): DashboardEntry {
  if (!productIdentifier) {
    throw new MissingOrderProductError(entry.id);
  }
  const product = findMockProduct(productIdentifier);
  if (!product) {
    throw new MissingOrderProductError(productIdentifier);
  }
  return withOrderProduct(entry, product);
}
