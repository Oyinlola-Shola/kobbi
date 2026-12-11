import type { MinorCurrencyAmount } from "@kobbi/api-contracts";

const displayLocale = "en-NG";

export function formatMinorCurrencyAmount({ amountMinor, currency }: MinorCurrencyAmount): string {
  const formatter = new Intl.NumberFormat(displayLocale, { style: "currency", currency });
  const fractionDigits = formatter.resolvedOptions().maximumFractionDigits ?? 2;
  return formatter.format(amountMinor / 10 ** fractionDigits);
}
