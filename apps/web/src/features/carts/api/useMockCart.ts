"use client";

import { useSyncExternalStore } from "react";
import { readMockCart, readMockCartOnServer, subscribeToMockCart, type MockCartLine } from "./mockCartStore";

export function useMockCart(): MockCartLine[] {
  return useSyncExternalStore(subscribeToMockCart, readMockCart, readMockCartOnServer);
}

export function useMockCartItemCount(): number {
  return useMockCart().reduce((itemCount, line) => itemCount + line.quantity, 0);
}
