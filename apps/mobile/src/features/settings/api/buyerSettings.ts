import { useSyncExternalStore } from 'react';
import { Appearance } from 'react-native';
import { initialBuyerSettings } from '../../../constants';
import type { BuyerSettings } from '../../../types';

let settings = initialBuyerSettings;
const listeners = new Set<() => void>();

export function updateBuyerSettings(update: Partial<BuyerSettings>) {
  if (update.displayMode) {
    Appearance.setColorScheme(update.displayMode === 'system' ? 'auto' : update.displayMode);
  }
  settings = { ...settings, ...update };
  listeners.forEach(listener => listener());
}

function subscribe(listener: () => void) {
  listeners.add(listener);
  return () => listeners.delete(listener);
}

export function useBuyerSettings() {
  return useSyncExternalStore(subscribe, () => settings, () => settings);
}
