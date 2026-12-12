import type { StoreAppearance } from "@kobbi/api-contracts";
import { resolveStoreThemeColors, storeThemeTemplates, type StoreThemeTemplate } from "@kobbi/mock-catalog";
import type { CSSProperties } from "react";

const headingFamilies: Record<StoreThemeTemplate["typography"]["headingFamily"], string> = {
  sans: "var(--font-sans)",
  serif: "var(--font-serif-wordmark)",
  rounded: '"SF Pro Rounded", ui-rounded, "Nunito", var(--font-sans)',
};

export function resolveStoreTheme(appearance: StoreAppearance): StoreThemeTemplate {
  return storeThemeTemplates[appearance.themeTemplate] ?? storeThemeTemplates.classic;
}

export function buildStoreThemeStyle(appearance: StoreAppearance): CSSProperties {
  const theme = resolveStoreTheme(appearance);
  const colors = resolveStoreThemeColors(appearance);
  return {
    "--store-page-color": colors.page,
    "--store-surface-color": colors.surface,
    "--store-text-color": colors.text,
    "--store-muted-text-color": colors.mutedText,
    "--store-border-color": colors.border,
    "--store-chip-color": theme.surfaceTone === "tinted" ? `color-mix(in srgb, ${colors.chip} 85%, transparent)` : colors.chip,
    "--store-accent-color": colors.accent,
    "--store-accent-contrast-color": colors.accentContrast,
    "--store-card-radius": `${theme.radii.card}px`,
    "--store-image-radius": `${theme.radii.image}px`,
    "--store-chip-radius": `${theme.radii.chip}px`,
    "--store-heading-family": headingFamilies[theme.typography.headingFamily],
    "--store-heading-weight": theme.typography.headingWeight,
    "--store-heading-transform": theme.typography.isUppercase ? "uppercase" : "none",
    "--store-heading-letter-spacing": `${theme.typography.headingLetterSpacing}px`,
    "--product-card-radius": `${theme.radii.image}px`,
    "--product-card-text-color": colors.text,
    "--product-card-muted-color": colors.mutedText,
    color: colors.text,
    colorScheme: colors.isDark ? "dark" : "light",
  } as CSSProperties;
}
