import Image from "next/image";
import Link from "next/link";
import { ProductCard } from "@/components/products/ProductCard";
import { ArrowRightIcon } from "@/components/ui/Icons";
import type { ProductSummary } from "../types/productTypes";
import styles from "./ProductRecommendations.module.css";

type ProductRecommendationsProps = {
  products: ProductSummary[];
  categoryName: string;
  categoryHref: string;
  categoryTileColor: string;
  categoryPreviewProducts: ProductSummary[];
  storeName: string;
  storeHref: string;
  storeCoverImageUrl: string;
};

export function ProductRecommendations({ products, categoryName, categoryHref, categoryTileColor, categoryPreviewProducts, storeName, storeHref, storeCoverImageUrl }: ProductRecommendationsProps) {
  const categoryCard = (
    <Link key="category-card" href={categoryHref} className={styles.categoryCard} style={{ backgroundColor: categoryTileColor }}>
      <span className={styles.categoryHeader}>
        <span className={styles.categoryEyebrow}>Shop all</span>
        <span className={styles.categoryAction} aria-hidden="true"><ArrowRightIcon size={16} /></span>
      </span>
      <span className={styles.categoryTitle}>{categoryName}</span>
      <span className={styles.categoryPreviews}>
        {categoryPreviewProducts.slice(0, 4).map((product) => (
          <span key={product.id} className={styles.categoryPreview}>
            <Image src={product.imageUrl} alt="" fill sizes="120px" className={styles.previewImage} />
          </span>
        ))}
      </span>
    </Link>
  );
  const storeCard = (
    <Link key="store-card" href={storeHref} className={styles.collectionCard}>
      <Image src={storeCoverImageUrl} alt="" fill sizes="280px" className={styles.collectionImage} />
      <span className={styles.collectionText}>
        <span className={styles.collectionTitle}>More from {storeName}</span>
        <span className={styles.collectionDescription}>Visit the store</span>
      </span>
    </Link>
  );
  const gridItems = products.map((product) => <ProductCard key={product.id} product={product} width="100%" showsDiscountBadge />);
  gridItems.splice(1, 0, categoryCard);
  gridItems.splice(6, 0, storeCard);

  return (
    <section className={styles.section} aria-labelledby="recommendations-heading">
      <h2 id="recommendations-heading" className={styles.heading}>You might also like</h2>
      <div className={styles.masonry}>
        {gridItems.map((gridItem, itemIndex) => (
          <div key={itemIndex} className={styles.masonryItem}>{gridItem}</div>
        ))}
      </div>
    </section>
  );
}
