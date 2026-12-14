"use client";

import Link from "next/link";
import { useSyncExternalStore } from "react";
import type { UserDisplayTheme } from "@kobbi/api-contracts";
import { colorThemeChangeEvent, colorThemeOptions } from "@/constants/colorTheme";
import { applyColorTheme } from "@/utils/colorTheme";
import { buyerCurrencyOptions, buyerLanguageOptions } from "../constants/buyerPreferences";
import { updateBuyerPreferences, useBuyerPreferences } from "../hooks/useBuyerPreferences";
import type { BuyerPreferences } from "../types";
import styles from "./BuyerSettings.module.css";

function subscribeToDisplayMode(onChange: () => void) {
  window.addEventListener(colorThemeChangeEvent, onChange);
  return () => window.removeEventListener(colorThemeChangeEvent, onChange);
}

function readDisplayMode(): UserDisplayTheme {
  const theme = document.documentElement.dataset.theme;
  return theme === "light" || theme === "dark" ? theme : "system";
}

export function BuyerSettings() {
  const preferences = useBuyerPreferences();
  const displayMode = useSyncExternalStore(subscribeToDisplayMode, readDisplayMode, () => "system" as const);

  return (
    <section className={styles.card} aria-labelledby="buyer-settings-heading">
      <h2 id="buyer-settings-heading">Settings</h2>
      <p>Currency and language preferences last until this page is reloaded and are not saved to your account.</p>
      <label className={styles.field}>
        <span>Currency</span>
        <select value={preferences.currency} onChange={(event) => updateBuyerPreferences({ currency: event.target.value as BuyerPreferences["currency"] })}>
          {buyerCurrencyOptions.map((currency) => <option key={currency.value} value={currency.value}>{currency.label}</option>)}
        </select>
      </label>
      <p>Prices remain in their original currency; conversion is not available.</p>
      <label className={styles.field}>
        <span>Language</span>
        <select value={preferences.language} onChange={(event) => updateBuyerPreferences({ language: event.target.value as BuyerPreferences["language"] })}>
          {buyerLanguageOptions.map((language) => <option key={language} value={language}>{language}</option>)}
        </select>
      </label>
      <p>The website remains in English; translations are not available.</p>
      <label className={styles.field}>
        <span>Display mode</span>
        <select value={displayMode} onChange={(event) => applyColorTheme(event.target.value as UserDisplayTheme)}>
          {colorThemeOptions.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
        </select>
      </label>
      <p>Display mode is saved in this browser when storage is available, not to your account.</p>
      <Link href="/help" className={styles.helpLink}>Visit the help centre</Link>
    </section>
  );
}
