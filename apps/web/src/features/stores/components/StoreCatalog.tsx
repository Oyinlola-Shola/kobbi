"use client";

import Image from "next/image";
import { useRef, useState } from "react";
import { ProductCard } from "@/components/products/ProductCard";
import { SlidersIcon } from "@/components/ui/Icons";
import { queryMockStoreProducts, type StoreProductFilters } from "../api/getMockStores";
import type { StoreProfile } from "@kobbi/api-contracts";
import glassStyles from "./StoreGlass.module.css";
import styles from "./StoreCatalog.module.css";
import { StoreProductToolbar } from "./StoreProductToolbar";

type StoreCatalogProps = {
  store: StoreProfile;
  shopAllImageUrl: string;
};

const defaultFilters: StoreProductFilters = { collectionSlug: null, isOnSaleOnly: false, isInStockOnly: false, maximumPriceMinor: null, sortOrder: "featured" };

export function StoreCatalog({ store, shopAllImageUrl }: StoreCatalogProps) {
  const productsReference = useRef<HTMLElement>(null);
  const [filters, setFilters] = useState(defaultFilters);
  const [isToolbarOpenOnMobile, setIsToolbarOpenOnMobile] = useState(false);
  const products = queryMockStoreProducts(store, filters);
  const selectedCollection = store.collections.find((collection) => collection.slug === filters.collectionSlug);
  const chips = [{ slug: null, name: "Shop all", imageUrl: shopAllImageUrl }, ...store.collections];

  function selectCollection(collectionSlug: string | null, scrollsToProducts: boolean) {
    setFilters((previousFilters) => ({ ...previousFilters, collectionSlug }));
    if (scrollsToProducts) {
      productsReference.current?.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }

  return (
    <>
      <nav aria-label={`${store.name} collections`} className={styles.chipRow}>
        {chips.map((chip) => (
          <button key={chip.name} type="button" className={`${glassStyles.glassButton} ${styles.collectionChip} ${filters.collectionSlug === chip.slug ? styles.selectedChip : ""}`} aria-pressed={filters.collectionSlug === chip.slug} onClick={() => selectCollection(chip.slug, false)}>
            <span className={styles.chipImage}>
              <Image src={chip.imageUrl} alt="" fill sizes="32px" />
            </span>
            {chip.name}
          </button>
        ))}
      </nav>
      {store.collections.length > 0 ? (
        <section className={styles.collectionsSection} aria-label="Collections">
          <div className={styles.collectionTiles}>
            {store.collections.map((collection) => (
              <button key={collection.slug} type="button" className={styles.collectionTileLink} onClick={() => selectCollection(collection.slug, true)}>
                <span className={styles.collectionTile}>
                  <span className={styles.collectionTileImage}>
                    <Image src={collection.imageUrl} alt="" fill sizes="(max-width: 767px) 50vw, 288px" />
                  </span>
                </span>
                <span className={styles.collectionTileName}>{collection.name}</span>
              </button>
            ))}
          </div>
        </section>
      ) : null}
      <section ref={productsReference} className={styles.productsSection} aria-labelledby="store-products-heading">
        <div className={styles.productsHeading}>
          <h2 id="store-products-heading">{selectedCollection ? selectedCollection.name : "Products"}</h2>
          <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarIcon} ${styles.mobileFilterButton}`} aria-label="Filters" aria-expanded={isToolbarOpenOnMobile} onClick={() => setIsToolbarOpenOnMobile((wasOpen) => !wasOpen)}>
            <SlidersIcon size={18} />
          </button>
        </div>
        <div className={`${styles.toolbarSlot} ${isToolbarOpenOnMobile ? styles.toolbarSlotOpen : ""}`}>
          <StoreProductToolbar filters={filters} onChange={setFilters} onReset={() => setFilters({ ...defaultFilters, collectionSlug: filters.collectionSlug })} />
        </div>
        <p className="visually-hidden" role="status">{products.length} products</p>
        {products.length > 0 ? (
          <div className={styles.productGrid}>
            {products.map((product) => (
              <ProductCard key={product.id} product={product} width="100%" showsDiscountBadge />
            ))}
          </div>
        ) : (
          <div className={styles.emptyState}>
            <p>No products match these filters.</p>
            <button type="button" className={`${glassStyles.glassButton} ${glassStyles.toolbarButton}`} onClick={() => setFilters(defaultFilters)}>
              Clear filters
            </button>
          </div>
        )}
      </section>
    </>
  );
}
