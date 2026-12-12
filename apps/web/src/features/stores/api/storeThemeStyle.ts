import type { StoreAppearance, StoreSummary } from "@kobbi/api-contracts";
import { storeThemeTemplates, type StoreThemeTemplate } from "@kobbi/mock-catalog";
import type { CSSProperties } from "react";
import { readableTextColor } from "@/utils/readableTextColor";

const headingFamilies: Record<StoreThemeTemplate["typography"]["headingFamily"], string> = {
  sans: "var(--font-sans)",
  serif: "var(--font-serif-wordmark)",
  rounded: '"SF Pro Rounded", ui-rounded, "Nunito", var(--font-sans)',
};

export function resolveStoreTheme(appearance: StoreAppearance): StoreThemeTemplate {
  return storeThemeTemplates[appearance.themeTemplate] ?? storeThemeTemplates.classic;
}

export function buildStoreThemeStyle(store: StoreSummary, appearance: StoreAppearance): CSSProperties {
  const theme = resolveStoreTheme(appearance);
  const pageColor = theme.usesStoreTint ? store.pageColor : theme.key === "playful" ? `color-mix(in srgb, ${appearance.accentColor} 12%, #ffffff)` : theme.colors.page;
  const chipColor = theme.usesStoreTint ? `color-mix(in srgb, ${store.glassColor} 85%, transparent)` : theme.colors.chip;
  return {
    "--store-page-color": pageColor,
    "--store-surface-color": theme.colors.surface,
    "--store-text-color": theme.colors.text,
    "--store-muted-text-color": theme.colors.mutedText,
    "--store-border-color": theme.usesStoreTint ? store.glassColor : theme.colors.border,
    "--store-chip-color": chipColor,
    "--store-accent-color": appearance.accentColor,
    "--store-accent-contrast-color": readableTextColor(appearance.accentColor),
    "--store-card-radius": `${theme.radii.card}px`,
    "--store-image-radius": `${theme.radii.image}px`,
    "--store-chip-radius": `${theme.radii.chip}px`,
    "--store-heading-family": headingFamilies[theme.typography.headingFamily],
    "--store-heading-weight": theme.typography.headingWeight,
    "--store-heading-transform": theme.typography.isUppercase ? "uppercase" : "none",
    "--store-heading-letter-spacing": `${theme.typography.headingLetterSpacing}px`,
    "--product-card-radius": `${theme.radii.image}px`,
    "--product-card-text-color": theme.colors.text,
    "--product-card-muted-color": theme.colors.mutedText,
    color: theme.colors.text,
    colorScheme: theme.key === "bold" ? "dark" : "light",
  } as CSSProperties;
}
