import { useSyncExternalStore } from "react";
import type { BuyerPreferences } from "../types";
import { initialBuyerPreferences } from "../constants";

let preferences = initialBuyerPreferences;
const listeners = new Set<() => void>();

export function updateBuyerPreferences(update: Partial<BuyerPreferences>) {
  preferences = { ...preferences, ...update };
  listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void) {
  listeners.add(listener);
  return () => listeners.delete(listener);
}

export function useBuyerPreferences() {
  return useSyncExternalStore(subscribe, () => preferences, () => initialBuyerPreferences);
}
