import type { StoreThemeTemplate } from "@kobbi/mock-catalog";
import type { CSSProperties } from "react";
import styles from "./StoreTemplateThumbnail.module.css";

type StoreTemplateThumbnailProps = {
  theme: StoreThemeTemplate;
  accentColor: string;
  storeName: string;
};

export function StoreTemplateThumbnail({ theme, accentColor, storeName }: StoreTemplateThumbnailProps) {
  const thumbnailStyle = {
    "--thumbnail-page": theme.key === "classic" ? "#e9e2d8" : theme.key === "playful" ? `color-mix(in srgb, ${accentColor} 16%, #ffffff)` : theme.colors.page,
    "--thumbnail-surface": theme.colors.surface,
    "--thumbnail-text": theme.colors.text,
    "--thumbnail-accent": accentColor,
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
