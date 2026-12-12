import { ProductCard } from "@/components/products/ProductCard";
import { ArrowRightIcon } from "@/components/ui/Icons";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import type { ProductSummary } from "@/features/products/types/productTypes";
import styles from "./CategorySections.module.css";

type CategoryShelfPairProps = {
  shelves: { title: string; products: ProductSummary[] }[];
};

export function CategoryShelfPair({ shelves }: CategoryShelfPairProps) {
  const visibleShelves = shelves.filter((shelf) => shelf.products.length > 0);
  if (visibleShelves.length === 0) {
    return null;
  }
  return (
    <div className={styles.shelfPair}>
      {visibleShelves.map((shelf) => (
        <section key={shelf.title} className={styles.shelfCard} aria-label={shelf.title}>
          <div className={styles.shelfHeading}>
            <h2>{shelf.title}</h2>
            <span className={styles.shelfArrow} aria-hidden="true">
              <ArrowRightIcon size={16} />
            </span>
          </div>
          <HorizontalRail gap={12} edgePadding="24px" controlsCenterTop={86}>
            {shelf.products.map((product) => (
              <ProductCard key={product.id} product={product} width="var(--shelf-card-width)" showsDiscountBadge />
            ))}
          </HorizontalRail>
        </section>
      ))}
    </div>
  );
}
