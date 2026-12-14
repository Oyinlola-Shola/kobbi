import type { UserDisplayTheme } from '@kobbi/api-contracts';

export type DisplayMode = UserDisplayTheme;

export type BuyerSettings = {
  currency: 'NGN' | 'USD' | 'GBP' | 'EUR';
  language: 'English (Nigeria)' | 'Yoruba' | 'Igbo' | 'Hausa' | 'Nigerian Pidgin' | 'French';
  displayMode: DisplayMode;
};

export type SettingsPage = 'settings' | 'help' | 'currency' | 'language' | 'displayMode';

export type InitialSettingsPage = Extract<SettingsPage, 'settings' | 'help'>;
