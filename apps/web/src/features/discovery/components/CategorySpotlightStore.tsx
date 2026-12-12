import Image from "next/image";
import Link from "next/link";
import { StoreWordmark } from "@/components/stores/StoreWordmark";
import { StarIcon } from "@/components/ui/Icons";
import { SectionHeading } from "@/features/marketplace/components/SectionHeading";
import type { ProductSummary } from "@/features/products/types/productTypes";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import { formatCompactCount } from "@/utils/formatCompactCount";
import styles from "./CategorySections.module.css";

type CategorySpotlightStoreProps = {
  store: StoreSummary;
  previewProducts: ProductSummary[];
};

export function CategorySpotlightStore({ store, previewProducts }: CategorySpotlightStoreProps) {
  return (
    <section className={styles.paddedSection} aria-labelledby="category-spotlight-heading">
      <SectionHeading headingIdentifier="category-spotlight-heading" title="In the spotlight" />
      <article className={styles.spotlightStore} style={{ backgroundColor: store.cardColor }}>
        <Image src={store.coverImageUrl} alt="" fill sizes="330px" className={styles.spotlightCover} />
        <Link href={`/stores/${store.slug}`} className={styles.spotlightLink}>
          <span className={styles.spotlightIdentity}>
            <span className={styles.spotlightName}>{store.name}</span>
            {store.rating !== null && store.reviewCount !== null ? (
              <span className={styles.spotlightRating}>
                <StarIcon size={10} />
                {store.rating} ({formatCompactCount(store.reviewCount).toUpperCase()})
              </span>
            ) : null}
          </span>
          <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} className={styles.spotlightWordmark} />
        </Link>
        <div className={styles.spotlightPreviews}>
          {previewProducts.map((product) => (
            <Link key={product.id} href={`/products/${product.slug}`} className={styles.spotlightPreview} aria-label={`View ${product.title} details`}>
              <Image src={product.imageUrl} alt="" fill sizes="100px" />
            </Link>
          ))}
        </div>
      </article>
    </section>
  );
}
