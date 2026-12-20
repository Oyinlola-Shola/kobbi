import { ProductCard } from "@/components/products/ProductCard";
import { EmptyState } from "@/components/ui/EmptyState";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { SectionHeading } from "@/features/marketplace/components/SectionHeading";
import type { CategoryPageData } from "@kobbi/api-contracts";
import { DEFAULT_CATEGORY_TILE_COLOR } from "@kobbi/api-contracts";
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
      {page.topRatedProducts.length === 0 && page.bestsellerProducts.length === 0 ? (
        <EmptyState illustration="search" title={`Nothing in ${page.category.name} yet`} body="Stores are still stocking this category. Check back soon, or explore what's trending today." action={{ label: "Explore the marketplace", href: "/" }} />
      ) : null}
      <CategoryTileRail tiles={page.editorialTiles} ariaLabel={`${page.category.name} edits`} />
      <CategoryShelfPair shelves={[{ title: "Top rated", products: page.topRatedProducts }, { title: "New this week", products: page.newThisWeekProducts }]} />
      <CategoryCollectionTiles title="Shop by collection" tiles={page.collectionTiles} tileColor={page.category.tileColor ?? DEFAULT_CATEGORY_TILE_COLOR} />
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
