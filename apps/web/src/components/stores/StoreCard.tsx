import Image from "next/image";
import Link from "next/link";
import type { ProductSummary, StoreWithPreviewProducts } from "@/features/marketplace/types/marketplaceHomeTypes";
import { formatCompactCount } from "@/utils/formatCompactCount";
import { StarIcon } from "../ui/Icons";
import { PricePill } from "../ui/PricePill";
import { SaveProductButton } from "../ui/SaveProductButton";
import styles from "./StoreCard.module.css";

type StoreCardProps = {
  storeWithPreviewProducts: StoreWithPreviewProducts;
  showsPreviewPrices: boolean;
};

function StoreProductPreview({ product, showsPrice }: { product: ProductSummary; showsPrice: boolean }) {
  return (
    <div className={styles.preview}>
      <Link href={`/products/${product.slug}`} className={styles.previewLink}>
        <Image src={product.imageUrl} alt={`View ${product.title} details`} fill sizes="160px" className={styles.previewImage} />
        {showsPrice ? <PricePill product={product} /> : null}
      </Link>
      <SaveProductButton productTitle={product.title} className={styles.previewSaveButton} />
    </div>
  );
}

export function StoreCard({ storeWithPreviewProducts, showsPreviewPrices }: StoreCardProps) {
  const { store, previewProducts } = storeWithPreviewProducts;
  const ratingText = store.rating !== null && store.reviewCount !== null ? `${store.rating} (${formatCompactCount(store.reviewCount)})` : "";

  return (
    <article className={styles.card} style={{ backgroundColor: store.accentColor }}>
      <div className={styles.cover}>
        <Image src={store.coverImageUrl} alt="" fill sizes="330px" className={styles.coverImage} />
      </div>
      <Link href={`/stores/${store.slug}`} className={styles.storeLink} aria-label={`${store.name} ${ratingText}`.trim()}>
        <span className={styles.wordmark}>{store.name}</span>
        {store.rating !== null && store.reviewCount !== null ? (
          <span className={styles.rating}>
            {store.rating}
            <StarIcon width={12} height={12} />
            ({formatCompactCount(store.reviewCount)})
          </span>
        ) : null}
      </Link>
      {previewProducts.length > 0 ? (
        <div className={styles.previewRow}>
          {previewProducts.slice(0, 2).map((product) => (
            <StoreProductPreview key={product.id} product={product} showsPrice={showsPreviewPrices} />
          ))}
        </div>
      ) : null}
    </article>
  );
}
