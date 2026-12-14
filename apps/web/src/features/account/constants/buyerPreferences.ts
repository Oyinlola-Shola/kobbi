import type { BuyerPreferences } from "../types";

export const initialBuyerPreferences: BuyerPreferences = { currency: "NGN", language: "English (Nigeria)" };

export const buyerCurrencyOptions: { value: BuyerPreferences["currency"]; label: string }[] = [
  { value: "NGN", label: "Nigerian naira (NGN)" },
  { value: "USD", label: "US dollar (USD)" },
  { value: "GBP", label: "British pound (GBP)" },
  { value: "EUR", label: "Euro (EUR)" },
];

export const buyerLanguageOptions: BuyerPreferences["language"][] = [
  "English (Nigeria)",
  "Yoruba",
  "Igbo",
  "Hausa",
  "Nigerian Pidgin",
  "French",
];
