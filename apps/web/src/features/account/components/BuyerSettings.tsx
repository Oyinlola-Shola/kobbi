"use client";

import Link from "next/link";
import { useSyncExternalStore } from "react";
import { applyColorTheme, colorThemeChangeEvent, type DisplayMode } from "@/utils/colorTheme";
import { type BuyerPreferences, updateBuyerPreferences, useBuyerPreferences } from "../api/buyerPreferences";
import styles from "./BuyerSettings.module.css";

const currencies: { value: BuyerPreferences["currency"]; label: string }[] = [
  { value: "NGN", label: "Nigerian naira (NGN)" },
  { value: "USD", label: "US dollar (USD)" },
  { value: "GBP", label: "British pound (GBP)" },
  { value: "EUR", label: "Euro (EUR)" },
];

const languages: BuyerPreferences["language"][] = ["English (Nigeria)", "Yoruba", "Igbo", "Hausa", "Nigerian Pidgin", "French"];

function subscribeToDisplayMode(onChange: () => void) {
  window.addEventListener(colorThemeChangeEvent, onChange);
  return () => window.removeEventListener(colorThemeChangeEvent, onChange);
}

function readDisplayMode(): DisplayMode {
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
          {currencies.map((currency) => <option key={currency.value} value={currency.value}>{currency.label}</option>)}
        </select>
      </label>
      <p>Prices remain in their original currency; conversion is not available.</p>
      <label className={styles.field}>
        <span>Language</span>
        <select value={preferences.language} onChange={(event) => updateBuyerPreferences({ language: event.target.value as BuyerPreferences["language"] })}>
          {languages.map((language) => <option key={language} value={language}>{language}</option>)}
        </select>
      </label>
      <p>The website remains in English; translations are not available.</p>
      <label className={styles.field}>
        <span>Display mode</span>
        <select value={displayMode} onChange={(event) => applyColorTheme(event.target.value as DisplayMode)}>
          <option value="system">System default</option>
          <option value="light">Light</option>
          <option value="dark">Dark</option>
        </select>
      </label>
      <p>Display mode is saved in this browser when storage is available, not to your account.</p>
      <Link href="/help" className={styles.helpLink}>Visit the help centre</Link>
    </section>
  );
}
