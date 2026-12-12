import Image from "next/image";
import Link from "next/link";
import type { ProductSummary } from "@/features/products/types/productTypes";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import { formatCompactCount } from "@/utils/formatCompactCount";
import { StarIcon } from "../ui/Icons";
import { PricePill } from "../ui/PricePill";
import { SaveProductButton } from "../ui/SaveProductButton";
import { StoreWordmark } from "./StoreWordmark";
import styles from "./StoreCard.module.css";

type StoreCardProps = {
  store: StoreSummary;
  previewProducts: ProductSummary[];
  showsPreviewPrices: boolean;
};

function StoreProductPreview({ product, showsPrice }: { product: ProductSummary; showsPrice: boolean }) {
  return (
    <div className={styles.preview} data-reveals-save-button>
      <Link href={`/products/${product.slug}`} className={styles.previewLink} aria-label={`View ${product.title} details`}>
        <Image src={product.imageUrl} alt="" fill sizes="150px" className={styles.previewImage} />
        {showsPrice ? <PricePill product={product} /> : null}
      </Link>
      <SaveProductButton productTitle={product.title} />
    </div>
  );
}

export function StoreCard({ store, previewProducts, showsPreviewPrices }: StoreCardProps) {
  const hasRating = store.rating !== null && store.reviewCount !== null;
  return (
    <article className={styles.card} style={{ backgroundColor: store.cardColor }}>
      <Image src={store.coverImageUrl} alt="" fill sizes="330px" className={styles.cover} />
      <span className={styles.scrim} aria-hidden="true" />
      <Link href={`/stores/${store.slug}`} className={styles.storeLink} aria-label={hasRating ? `${store.name}, rated ${store.rating}` : store.name}>
        <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} className={styles.wordmark} />
        {hasRating ? (
          <span className={styles.rating}>
            {store.rating}
            <StarIcon size={12} />
            ({formatCompactCount(store.reviewCount ?? 0).toUpperCase()})
          </span>
        ) : null}
      </Link>
      <div className={styles.previewRow}>
        {previewProducts.slice(0, 2).map((product) => (
          <StoreProductPreview key={product.id} product={product} showsPrice={showsPreviewPrices} />
        ))}
      </div>
      <span className={styles.outline} aria-hidden="true" />
    </article>
  );
}
