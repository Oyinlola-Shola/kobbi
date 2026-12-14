import type { BuyerSettings, SettingsPage } from '../types';

export const initialBuyerSettings: BuyerSettings = {
  currency: 'NGN',
  language: 'English (Nigeria)',
  displayMode: 'system',
};

export const settingsPageTitles: Record<SettingsPage, string> = {
  settings: 'Settings',
  help: 'Help centre',
  currency: 'Currency',
  language: 'Language',
  displayMode: 'Display mode',
};

export const currencyOptions: { value: BuyerSettings['currency']; label: string }[] = [
  { value: 'NGN', label: 'Nigerian naira (NGN)' },
  { value: 'USD', label: 'US dollar (USD)' },
  { value: 'GBP', label: 'British pound (GBP)' },
  { value: 'EUR', label: 'Euro (EUR)' },
];

export const languageOptions: BuyerSettings['language'][] = ['English (Nigeria)', 'Yoruba', 'Igbo', 'Hausa', 'Nigerian Pidgin', 'French'];

export const displayModeOptions: { value: BuyerSettings['displayMode']; label: string; description: string }[] = [
  { value: 'system', label: 'System default', description: 'Follow your device settings' },
  { value: 'light', label: 'Light', description: 'Use a light appearance' },
  { value: 'dark', label: 'Dark', description: 'Use a dark appearance' },
];
