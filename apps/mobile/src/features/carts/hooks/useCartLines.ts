import type { CartLineInput } from '@kobbi/api-contracts';
import { useSyncExternalStore } from 'react';
import { useCartLineStore } from '../../../app/providers/CartLineStoreProvider';

export function useCartLines(): CartLineInput[] {
  const cartLineStore = useCartLineStore();
  return useSyncExternalStore(cartLineStore.subscribe, cartLineStore.readCartLines);
}

export function useCartItemCount(): number {
  return useCartLines().reduce((itemCount, line) => itemCount + line.quantity, 0);
}
