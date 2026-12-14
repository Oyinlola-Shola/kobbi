import { useSyncExternalStore } from 'react';
import { Appearance } from 'react-native';

export type DisplayMode = 'system' | 'light' | 'dark';
export type BuyerSettings = {
  currency: 'NGN' | 'USD' | 'GBP' | 'EUR';
  language: 'English (Nigeria)' | 'Yoruba' | 'Igbo' | 'Hausa' | 'Nigerian Pidgin' | 'French';
  displayMode: DisplayMode;
};

const initialSettings: BuyerSettings = {
  currency: 'NGN',
  language: 'English (Nigeria)',
  displayMode: 'system',
};

let settings = initialSettings;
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
