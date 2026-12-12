"use client";

import type { StoreAppearance } from "@kobbi/api-contracts";
import { useSyncExternalStore } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";

const appearanceStorageKeyPrefix = "kobbi-mock-store-appearance:";
const appearanceChangeEvent = "kobbi-mock-store-appearance-change";
const serializedCache = new Map<string, { serialized: string | null; appearance: StoreAppearance | null }>();

function readStoredAppearance(storeSlug: string): StoreAppearance | null {
  let serialized: string | null = null;
  try {
    serialized = window.localStorage.getItem(appearanceStorageKeyPrefix + storeSlug);
  } catch {
    serialized = null;
  }
  const cached = serializedCache.get(storeSlug);
  if (cached && cached.serialized === serialized) {
    return cached.appearance;
  }
  const appearance = serialized ? (JSON.parse(serialized) as StoreAppearance) : null;
  serializedCache.set(storeSlug, { serialized, appearance });
  return appearance;
}

function subscribeToAppearance(onChange: () => void): () => void {
  window.addEventListener(appearanceChangeEvent, onChange);
  window.addEventListener("storage", onChange);
  return () => {
    window.removeEventListener(appearanceChangeEvent, onChange);
    window.removeEventListener("storage", onChange);
  };
}

export function saveMockStoreAppearance(storeSlug: string, appearance: StoreAppearance): void {
  try {
    window.localStorage.setItem(appearanceStorageKeyPrefix + storeSlug, JSON.stringify(appearance));
  } catch {
    return;
  }
  window.dispatchEvent(new Event(appearanceChangeEvent));
}

export function useResolvedStoreAppearance(storeSlug: string, publishedAppearance: StoreAppearance): StoreAppearance {
  const storedAppearance = useSyncExternalStore(subscribeToAppearance, () => readStoredAppearance(storeSlug), () => null);
  return catalogDataSource === "mock" && storedAppearance ? storedAppearance : publishedAppearance;
}
