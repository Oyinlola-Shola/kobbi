import type { StoreThemeTemplate } from "@kobbi/mock-catalog";

export const storeHeadingFamilies: Record<StoreThemeTemplate["typography"]["headingFamily"], string> = {
  sans: "var(--font-sans)",
  serif: "var(--font-serif-wordmark)",
  rounded: '"SF Pro Rounded", ui-rounded, "Nunito", var(--font-sans)',
};
