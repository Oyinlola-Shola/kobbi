import { createContext, useContext, type ReactNode } from 'react';
import type { CartLineStore } from '../../features/carts/api/cartLineStore';

const CartLineStoreContext = createContext<CartLineStore | null>(null);

export function CartLineStoreProvider({ cartLineStore, children }: { cartLineStore: CartLineStore; children: ReactNode }) {
  return <CartLineStoreContext.Provider value={cartLineStore}>{children}</CartLineStoreContext.Provider>;
}

export function useCartLineStore(): CartLineStore {
  const cartLineStore = useContext(CartLineStoreContext);
  if (!cartLineStore) {
    throw new Error('useCartLineStore must be used inside CartLineStoreProvider.');
  }
  return cartLineStore;
}
