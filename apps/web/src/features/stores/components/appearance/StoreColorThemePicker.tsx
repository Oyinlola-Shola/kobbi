import type { StoreColorThemeKey } from "@kobbi/api-contracts";
import { listStoreColorThemesForCategory, storeColorThemeKeys, storeColorThemes, type StoreColorTheme } from "@kobbi/mock-catalog";
import type { CSSProperties } from "react";
import styles from "./StoreColorThemePicker.module.css";

type StoreColorThemePickerProps = {
  selectedColorTheme: StoreColorThemeKey;
  mainCategoryName: string | null;
  mainCategorySlug: string | null;
  onSelect: (colorTheme: StoreColorThemeKey) => void;
};

function ColorThemeOption({ colorTheme, isSelected, onSelect }: { colorTheme: StoreColorTheme; isSelected: boolean; onSelect: () => void }) {
  return (
    <label className={`${styles.option} ${isSelected ? styles.selectedOption : ""}`} style={{ "--theme-accent": colorTheme.accent } as CSSProperties}>
      <input type="radio" name="colour-theme" value={colorTheme.key} checked={isSelected} onChange={onSelect} className="visually-hidden" />
      <span className={styles.swatch} aria-hidden="true">
        <span className={styles.swatchTint} />
        <span className={styles.swatchAccent} />
      </span>
      <span className={styles.optionText}>
        <span className={styles.optionName}>{colorTheme.name}</span>
        <span className={styles.optionMood}>{colorTheme.mood}</span>
      </span>
    </label>
  );
}

export function StoreColorThemePicker({ selectedColorTheme, mainCategoryName, mainCategorySlug, onSelect }: StoreColorThemePickerProps) {
  const recommendedThemes = mainCategorySlug ? listStoreColorThemesForCategory(mainCategorySlug) : [];
  const otherThemes = storeColorThemeKeys.map((key) => storeColorThemes[key]).filter((colorTheme) => !recommendedThemes.includes(colorTheme));
  return (
    <fieldset className={styles.picker}>
      <legend className={styles.legend}>Colour theme</legend>
      {recommendedThemes.length > 0 ? (
        <>
          <p className={styles.groupLabel}>Recommended for {mainCategoryName}</p>
          <div className={styles.optionGrid}>
            {recommendedThemes.map((colorTheme) => (
              <ColorThemeOption key={colorTheme.key} colorTheme={colorTheme} isSelected={selectedColorTheme === colorTheme.key} onSelect={() => onSelect(colorTheme.key)} />
            ))}
          </div>
        </>
      ) : null}
      <p className={styles.groupLabel}>{recommendedThemes.length > 0 ? "All colour themes" : "Colour themes"}</p>
      <div className={styles.optionGrid}>
        {otherThemes.map((colorTheme) => (
          <ColorThemeOption key={colorTheme.key} colorTheme={colorTheme} isSelected={selectedColorTheme === colorTheme.key} onSelect={() => onSelect(colorTheme.key)} />
        ))}
      </div>
    </fieldset>
  );
}
