import { createContext, useContext, type ReactNode } from 'react';
import type { CartLineStore } from '../../features/carts/api/cartLineStore';
import { MissingProviderError } from '../../errors';

const CartLineStoreContext = createContext<CartLineStore | null>(null);

export function CartLineStoreProvider({ cartLineStore, children }: { cartLineStore: CartLineStore; children: ReactNode }) {
  return <CartLineStoreContext.Provider value={cartLineStore}>{children}</CartLineStoreContext.Provider>;
}

export function useCartLineStore(): CartLineStore {
  const cartLineStore = useContext(CartLineStoreContext);
  if (!cartLineStore) {
    throw new MissingProviderError('CartLineStoreProvider');
  }
  return cartLineStore;
}
