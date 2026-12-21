"use client";

import type { MarketplaceCategory, ProductSummary, StoreAppearance, StoreProfile } from "@kobbi/api-contracts";
import { storeColorThemes, storeThemeTemplateKeys, storeThemeTemplates } from "@kobbi/mock-catalog";
import Link from "next/link";
import { useState } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { catalogApi } from "@/services/catalogApi";
import { saveMockStoreAppearance, useResolvedStoreAppearance } from "../../api/mockStoreAppearanceStore";
import { StoreThemeFrame } from "../StoreThemeFrame";
import { StoreColorThemePicker } from "./StoreColorThemePicker";
import { StoreTemplateThumbnail } from "./StoreTemplateThumbnail";
import styles from "./StoreAppearanceEditor.module.css";

type StoreAppearanceFormProps = {
  store: StoreProfile;
  products: ProductSummary[];
  categories: MarketplaceCategory[];
  publishedAppearance: StoreAppearance;
};

function findMainCategory(products: ProductSummary[], categories: MarketplaceCategory[]): MarketplaceCategory | null {
  const productCountByCategory = new Map<string, number>();
  for (const product of products) {
    if (product.categorySlug === null) continue;
    productCountByCategory.set(product.categorySlug, (productCountByCategory.get(product.categorySlug) ?? 0) + 1);
  }
  const mainCategorySlug = [...productCountByCategory.entries()].sort((first, second) => second[1] - first[1])[0]?.[0];
  return categories.find((category) => category.slug === mainCategorySlug) ?? null;
}

export function StoreAppearanceForm({ store, products, categories, publishedAppearance }: StoreAppearanceFormProps) {
  const savedAppearance = useResolvedStoreAppearance(store.slug, publishedAppearance);
  const [draftAppearance, setDraftAppearance] = useState<StoreAppearance | null>(null);
  const [saveStatus, setSaveStatus] = useState<"idle" | "saving" | "saved" | "failed">("idle");
  const appearance = draftAppearance ?? savedAppearance;
  const mainCategory = findMainCategory(products, categories);
  const hasChanges = draftAppearance !== null && (draftAppearance.themeTemplate !== savedAppearance.themeTemplate || draftAppearance.colorTheme !== savedAppearance.colorTheme);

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
        <p className={styles.intro}>Choose a layout and a colour theme that match your brand. Only you, as the store owner, can change this. Buyers see it as soon as you save.</p>
        <fieldset className={styles.fieldset}>
          <legend className={styles.legend}>Layout</legend>
          <div className={styles.templateGrid}>
            {storeThemeTemplateKeys.map((templateKey) => {
              const isSelected = appearance.themeTemplate === templateKey;
              return (
                <label key={templateKey} className={`${styles.templateOption} ${isSelected ? styles.selectedOption : ""}`}>
                  <input type="radio" name="theme-template" value={templateKey} checked={isSelected} onChange={() => updateDraft({ themeTemplate: templateKey })} className="visually-hidden" />
                  <StoreTemplateThumbnail appearance={{ themeTemplate: templateKey, colorTheme: appearance.colorTheme }} storeName={store.name} />
                  <span className={styles.templateName}>{storeThemeTemplates[templateKey].name}</span>
                  <span className={styles.templateDescription}>{storeThemeTemplates[templateKey].description}</span>
                </label>
              );
            })}
          </div>
        </fieldset>
        <StoreColorThemePicker selectedColorTheme={appearance.colorTheme} mainCategoryName={mainCategory?.name ?? null} mainCategorySlug={mainCategory?.slug ?? null} onSelect={(colorTheme) => updateDraft({ colorTheme })} />
        <div className={styles.actions}>
          <button type="button" className={styles.saveButton} disabled={!hasChanges || saveStatus === "saving"} onClick={saveAppearance}>
            {saveStatus === "saving" ? "Saving…" : "Save changes"}
          </button>
          <Link href={`/stores/${store.slug}`} className={styles.viewButton}>View store</Link>
        </div>
        <p className={styles.status} role="status">
          {saveStatus === "saved" ? `Saved. ${store.name} now uses ${storeThemeTemplates[savedAppearance.themeTemplate].name} in ${storeColorThemes[savedAppearance.colorTheme].name}.` : saveStatus === "failed" ? "We couldn't save your changes. Try again." : hasChanges ? "You have unsaved changes." : ""}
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
