import { ProductCard } from "@/components/products/ProductCard";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { SectionHeading } from "@/features/marketplace/components/SectionHeading";
import type { CategoryPageData } from "../types/categoryPageTypes";
import { CategoryCollectionTiles } from "./CategoryCollectionTiles";
import { CategoryHeader } from "./CategoryHeader";
import { CategoryShelfPair } from "./CategoryShelfPair";
import { CategorySpotlightStore } from "./CategorySpotlightStore";
import { CategoryTileRail } from "./CategoryTileRail";
import styles from "./CategoryPage.module.css";

type CategoryPageProps = {
  page: CategoryPageData;
};

export function CategoryPage({ page }: CategoryPageProps) {
  return (
    <main className={styles.page}>
      <CategoryHeader categoryName={page.category.name} subcategoryPills={page.subcategoryPills} />
      <CategoryTileRail tiles={page.editorialTiles} ariaLabel={`${page.category.name} edits`} />
      <CategoryShelfPair shelves={[{ title: "Top rated", products: page.topRatedProducts }, { title: "New this week", products: page.newThisWeekProducts }]} />
      <CategoryCollectionTiles title="Shop by collection" tiles={page.collectionTiles} tileColor={page.category.tileColor} />
      {page.spotlightStore ? <CategorySpotlightStore store={page.spotlightStore.store} previewProducts={page.spotlightStore.previewProducts} /> : null}
      {page.bestsellerProducts.length > 0 ? (
        <section aria-labelledby="category-bestsellers-heading">
          <div className={styles.headingRow}>
            <SectionHeading headingIdentifier="category-bestsellers-heading" title="Bestsellers" />
          </div>
          <HorizontalRail controlsCenterTop={96}>
            {page.bestsellerProducts.map((product) => (
              <ProductCard key={product.id} product={product} showsDiscountBadge />
            ))}
          </HorizontalRail>
        </section>
      ) : null}
      <CategoryTileRail tiles={page.curationTiles} ariaLabel={`${page.category.name} curations`} />
    </main>
  );
}
