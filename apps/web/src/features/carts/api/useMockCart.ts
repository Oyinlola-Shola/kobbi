"use client";

import type { CartLineInput, StoreCart } from "@kobbi/api-contracts";
import { useEffect, useState, useSyncExternalStore } from "react";
import { catalogApi } from "@/services/catalogApi";
import { readMockCart, readMockCartOnServer, subscribeToMockCart } from "./mockCartStore";

export function useMockCart(): CartLineInput[] {
  return useSyncExternalStore(subscribeToMockCart, readMockCart, readMockCartOnServer);
}

export function useMockCartItemCount(): number {
  return useMockCart().reduce((itemCount, line) => itemCount + line.quantity, 0);
}

export function useStoreCarts(): { storeCarts: StoreCart[]; isLoading: boolean } {
  const cartLines = useMockCart();
  const [pricedCarts, setPricedCarts] = useState<{ cartLines: CartLineInput[]; storeCarts: StoreCart[] } | null>(null);
  useEffect(() => {
    let isCurrent = true;
    catalogApi.priceStoreCarts(cartLines).then((storeCarts) => {
      if (isCurrent) {
        setPricedCarts({ cartLines, storeCarts });
      }
    });
    return () => {
      isCurrent = false;
    };
  }, [cartLines]);
  return { storeCarts: pricedCarts?.storeCarts ?? [], isLoading: pricedCarts?.cartLines !== cartLines };
}
