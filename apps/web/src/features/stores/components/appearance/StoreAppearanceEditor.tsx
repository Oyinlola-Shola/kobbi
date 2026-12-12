"use client";

import type { ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import { storeAccentSwatches, storeThemeTemplateKeys, storeThemeTemplates } from "@kobbi/mock-catalog";
import Link from "next/link";
import { useState } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { catalogApi } from "@/services/catalogApi";
import { saveMockStoreAppearance, useResolvedStoreAppearance } from "../../api/mockStoreAppearanceStore";
import { StoreThemeFrame } from "../StoreThemeFrame";
import { StoreTemplateThumbnail } from "./StoreTemplateThumbnail";
import styles from "./StoreAppearanceEditor.module.css";

type StoreAppearanceEditorProps = {
  store: StoreProfile;
  products: ProductSummary[];
};

export function StoreAppearanceEditor({ store, products }: StoreAppearanceEditorProps) {
  const savedAppearance = useResolvedStoreAppearance(store.slug, store.appearance);
  const [draftAppearance, setDraftAppearance] = useState<StoreAppearance | null>(null);
  const [saveStatus, setSaveStatus] = useState<"idle" | "saving" | "saved" | "failed">("idle");
  const appearance = draftAppearance ?? savedAppearance;
  const hasChanges = draftAppearance !== null && (draftAppearance.themeTemplate !== savedAppearance.themeTemplate || draftAppearance.accentColor !== savedAppearance.accentColor);

  function updateDraft(changes: Partial<StoreAppearance>) {
    setDraftAppearance({ ...appearance, ...changes });
    setSaveStatus("idle");
  }

  async function saveAppearance() {
    setSaveStatus("saving");
    try {
      const updatedAppearance = await catalogApi.updateStoreAppearance(store.slug, appearance);
      if (catalogDataSource === "mock") {
        saveMockStoreAppearance(store.slug, updatedAppearance);
      }
      setDraftAppearance(null);
      setSaveStatus("saved");
    } catch {
      setSaveStatus("failed");
    }
  }

  return (
    <main className={styles.editor}>
      <section className={styles.controls} aria-labelledby="appearance-heading">
        <p className={styles.eyebrow}>{store.name}</p>
        <h1 id="appearance-heading" className={styles.heading}>Store appearance</h1>
        <p className={styles.intro}>Pick a template and an accent colour so your store matches your brand. Buyers see the change as soon as you save.</p>
        <fieldset className={styles.fieldset}>
          <legend className={styles.legend}>Template</legend>
          <div className={styles.templateGrid}>
            {storeThemeTemplateKeys.map((templateKey) => {
              const theme = storeThemeTemplates[templateKey];
              const isSelected = appearance.themeTemplate === templateKey;
              return (
                <label key={templateKey} className={`${styles.templateOption} ${isSelected ? styles.selectedOption : ""}`}>
                  <input type="radio" name="theme-template" value={templateKey} checked={isSelected} onChange={() => updateDraft({ themeTemplate: templateKey })} className="visually-hidden" />
                  <StoreTemplateThumbnail theme={theme} accentColor={appearance.accentColor} storeName={store.name} />
                  <span className={styles.templateName}>{theme.name}</span>
                  <span className={styles.templateDescription}>{theme.description}</span>
                </label>
              );
            })}
          </div>
        </fieldset>
        <fieldset className={styles.fieldset}>
          <legend className={styles.legend}>Accent colour</legend>
          <div className={styles.swatches}>
            {storeAccentSwatches.map((swatch) => (
              <label key={swatch} className={`${styles.swatch} ${appearance.accentColor === swatch ? styles.selectedSwatch : ""}`} style={{ backgroundColor: swatch }}>
                <input type="radio" name="accent-colour" value={swatch} checked={appearance.accentColor === swatch} onChange={() => updateDraft({ accentColor: swatch })} className="visually-hidden" />
                <span className="visually-hidden">{swatch}</span>
              </label>
            ))}
            <label className={styles.customColour}>
              <input type="color" value={appearance.accentColor} onChange={(event) => updateDraft({ accentColor: event.target.value })} />
              Custom
            </label>
          </div>
        </fieldset>
        <div className={styles.actions}>
          <button type="button" className={styles.saveButton} disabled={!hasChanges || saveStatus === "saving"} onClick={saveAppearance}>
            {saveStatus === "saving" ? "Saving…" : "Save changes"}
          </button>
          <Link href={`/stores/${store.slug}`} className={styles.viewButton}>View store</Link>
        </div>
        <p className={styles.status} role="status">
          {saveStatus === "saved" ? `Saved. ${store.name} now uses the ${storeThemeTemplates[savedAppearance.themeTemplate].name} template.` : saveStatus === "failed" ? "We couldn't save your changes. Try again." : hasChanges ? "You have unsaved changes." : ""}
        </p>
      </section>
      <section className={styles.preview} aria-label="Live preview">
        <p className={styles.previewLabel}>Live preview</p>
        <div className={styles.previewViewport}>
          <StoreThemeFrame store={store} initialProducts={products} previewAppearance={appearance} />
        </div>
      </section>
    </main>
  );
}
