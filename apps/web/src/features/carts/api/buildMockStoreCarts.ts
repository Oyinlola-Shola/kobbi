import type { MinorCurrencyAmount } from "@kobbi/api-contracts";
import { findMockProduct } from "@/features/products/api/getMockProducts";
import type { ProductSummary } from "@/features/products/types/productTypes";
import { findMockStore, toStoreSummary } from "@/features/stores/api/getMockStores";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import type { MockCartLine } from "./mockCartStore";

export type StoreCartLine = { product: ProductSummary; quantity: number; lineTotal: MinorCurrencyAmount };

export type StoreCart = { store: StoreSummary; lines: StoreCartLine[]; itemCount: number; subtotal: MinorCurrencyAmount };

export function buildMockStoreCarts(cartLines: MockCartLine[]): StoreCart[] {
  const cartsByStore = new Map<string, StoreCart>();
  for (const cartLine of cartLines) {
    const product = findMockProduct(cartLine.productSlug);
    const store = product ? findMockStore(product.storeSlug) : undefined;
    if (!product || !store) {
      continue;
    }
    const storeCart = cartsByStore.get(store.slug) ?? { store: toStoreSummary(store), lines: [], itemCount: 0, subtotal: { amountMinor: 0, currency: product.price.currency } };
    const lineTotal = { amountMinor: product.price.amountMinor * cartLine.quantity, currency: product.price.currency };
    storeCart.lines.push({ product, quantity: cartLine.quantity, lineTotal });
    storeCart.itemCount += cartLine.quantity;
    storeCart.subtotal = { amountMinor: storeCart.subtotal.amountMinor + lineTotal.amountMinor, currency: lineTotal.currency };
    cartsByStore.set(store.slug, storeCart);
  }
  return [...cartsByStore.values()];
}
