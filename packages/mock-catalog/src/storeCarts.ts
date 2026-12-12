import type { CartLineInput, StoreCart } from "@kobbi/api-contracts";
import { findMockProduct } from "./products";
import { findMockStore, toStoreSummary } from "./storeQueries";

export function buildMockStoreCarts(cartLines: CartLineInput[]): StoreCart[] {
  const cartsByStore = new Map<string, StoreCart>();
  for (const cartLine of cartLines) {
    const product = findMockProduct(cartLine.productIdentifier);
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
