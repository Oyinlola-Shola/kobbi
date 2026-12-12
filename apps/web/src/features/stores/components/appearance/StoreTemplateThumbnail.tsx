import type { StoreAppearance } from "@kobbi/api-contracts";
import { resolveStoreThemeColors, storeThemeTemplates } from "@kobbi/mock-catalog";
import type { CSSProperties } from "react";
import styles from "./StoreTemplateThumbnail.module.css";

type StoreTemplateThumbnailProps = {
  appearance: StoreAppearance;
  storeName: string;
};

export function StoreTemplateThumbnail({ appearance, storeName }: StoreTemplateThumbnailProps) {
  const theme = storeThemeTemplates[appearance.themeTemplate];
  const colors = resolveStoreThemeColors(appearance);
  const thumbnailStyle = {
    "--thumbnail-page": colors.page,
    "--thumbnail-surface": colors.surface,
    "--thumbnail-text": colors.text,
    "--thumbnail-accent": colors.accent,
    "--thumbnail-accent-contrast": colors.accentContrast,
    "--thumbnail-radius": `${Math.min(theme.radii.card, 14)}px`,
    "--thumbnail-heading-weight": theme.typography.headingWeight,
  } as CSSProperties;
  return (
    <span className={`${styles.thumbnail} ${styles[`thumbnail_${theme.bannerLayout}`]}`} style={thumbnailStyle} aria-hidden="true">
      <span className={styles.thumbnailBanner}>
        <span className={`${styles.thumbnailName} ${theme.typography.headingFamily === "serif" ? styles.thumbnailSerif : ""}`}>
          {theme.typography.isUppercase ? storeName.toUpperCase() : storeName}
        </span>
      </span>
      <span className={styles.thumbnailProducts}>
        <span />
        <span />
        <span />
      </span>
    </span>
  );
}
