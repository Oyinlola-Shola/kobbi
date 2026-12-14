import { useSyncExternalStore } from "react";

export type BuyerPreferences = {
  currency: "NGN" | "USD" | "GBP" | "EUR";
  language: "English (Nigeria)" | "Yoruba" | "Igbo" | "Hausa" | "Nigerian Pidgin" | "French";
};

const initialPreferences: BuyerPreferences = { currency: "NGN", language: "English (Nigeria)" };
let preferences = initialPreferences;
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
  return useSyncExternalStore(subscribe, () => preferences, () => initialPreferences);
}
