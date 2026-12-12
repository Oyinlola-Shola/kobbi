"use client";

import { useState } from "react";
import { CheckCircleIcon, ChevronDownIcon, CloseIcon, SlidersIcon } from "@/components/ui/Icons";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import type { StoreProductFilters, StoreProductSortOrder } from "../api/getMockStores";
import glassStyles from "./StoreGlass.module.css";
import styles from "./StoreProductToolbar.module.css";

type StoreProductToolbarProps = {
  filters: StoreProductFilters;
  onChange: (nextFilters: StoreProductFilters) => void;
  onReset: () => void;
};

const sortOptions: { value: StoreProductSortOrder; label: string }[] = [
  { value: "featured", label: "Featured" },
  { value: "newest", label: "Newest" },
  { value: "priceAscending", label: "Price: low to high" },
  { value: "priceDescending", label: "Price: high to low" },
];

const priceLimitsMinor = [5000000, 10000000, 25000000];

export function StoreProductToolbar({ filters, onChange, onReset }: StoreProductToolbarProps) {
  const [openMenu, setOpenMenu] = useState<"sort" | "price" | null>(null);
  const hasActiveFilters = filters.isOnSaleOnly || filters.isInStockOnly || filters.maximumPriceMinor !== null || filters.sortOrder !== "featured";
  const priceOptions = [{ value: null, label: "Any price" }, ...priceLimitsMinor.map((limit) => ({ value: limit, label: `Under ${formatMinorCurrencyAmount({ amountMinor: limit, currency: "NGN" }).replace(".00", "")}` }))];

  function toggleMenu(menu: "sort" | "price") {
    setOpenMenu((previousMenu) => (previousMenu === menu ? null : menu));
  }

  return (
    <div className={styles.toolbar} onBlur={(event) => !event.currentTarget.contains(event.relatedTarget as Node | null) && setOpenMenu(null)}>
      <span className={`${glassStyles.glassButton} ${glassStyles.toolbarIcon}`} aria-hidden="true">
        <SlidersIcon size={18} />
      </span>
      <div className={styles.menuAnchor}>
        <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarButton}`} aria-expanded={openMenu === "sort"} onClick={() => toggleMenu("sort")}>
          Sort by
          <ChevronDownIcon size={16} />
        </button>
        {openMenu === "sort" ? (
          <div className={styles.menuPanel} role="menu">
            {sortOptions.map((option) => (
              <button key={option.value} type="button" role="menuitemradio" aria-checked={filters.sortOrder === option.value} className={styles.menuItem} onClick={() => { onChange({ ...filters, sortOrder: option.value }); setOpenMenu(null); }}>
                {option.label}
                {filters.sortOrder === option.value ? <CheckCircleIcon size={16} /> : null}
              </button>
            ))}
          </div>
        ) : null}
      </div>
      <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarButton} ${filters.isOnSaleOnly ? glassStyles.activeToolbarButton : ""}`} aria-pressed={filters.isOnSaleOnly} onClick={() => onChange({ ...filters, isOnSaleOnly: !filters.isOnSaleOnly })}>
        On sale
      </button>
      <div className={styles.menuAnchor}>
        <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarButton} ${filters.maximumPriceMinor !== null ? glassStyles.activeToolbarButton : ""}`} aria-expanded={openMenu === "price"} onClick={() => toggleMenu("price")}>
          Price
          <ChevronDownIcon size={16} />
        </button>
        {openMenu === "price" ? (
          <div className={styles.menuPanel} role="menu">
            {priceOptions.map((option) => (
              <button key={option.label} type="button" role="menuitemradio" aria-checked={filters.maximumPriceMinor === option.value} className={styles.menuItem} onClick={() => { onChange({ ...filters, maximumPriceMinor: option.value }); setOpenMenu(null); }}>
                {option.label}
                {filters.maximumPriceMinor === option.value ? <CheckCircleIcon size={16} /> : null}
              </button>
            ))}
          </div>
        ) : null}
      </div>
      <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarButton} ${filters.isInStockOnly ? glassStyles.activeToolbarButton : ""}`} aria-pressed={filters.isInStockOnly} onClick={() => onChange({ ...filters, isInStockOnly: !filters.isInStockOnly })}>
        In-stock
      </button>
      {hasActiveFilters ? (
        <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarIcon}`} aria-label="Clear filters" onClick={onReset}>
          <CloseIcon size={16} />
        </button>
      ) : null}
    </div>
  );
}
