import Link from "next/link";
import { StarIcon } from "@/components/ui/Icons";
import { StarRating } from "@/components/ui/StarRating";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import { formatCompactCount } from "@/utils/formatCompactCount";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import type { ProductDetail } from "../types/productTypes";
import { ProductPurchaseActions } from "./ProductPurchaseActions";
import { ProductStoreMenu } from "./ProductStoreMenu";
import styles from "./ProductPurchasePanel.module.css";

type ProductPurchasePanelProps = {
  product: ProductDetail;
  store: StoreSummary;
};

export function ProductPurchasePanel({ product, store }: ProductPurchasePanelProps) {
  return (
    <div className={styles.panel}>
      <div className={styles.storeRowLine}>
        <Link href={`/stores/${store.slug}`} className={styles.storeRow}>
          <span className={styles.storeLogo} style={{ color: store.cardColor }} aria-hidden="true">{store.name.charAt(0)}</span>
          <span className={styles.storeText}>
            <span className={styles.storeName}>{store.name}</span>
            {store.rating !== null && store.reviewCount !== null ? (
              <span className={styles.storeRating}>
                {store.rating}
                <StarIcon size={12} />
                ({formatCompactCount(store.reviewCount).toUpperCase()})
              </span>
            ) : null}
          </span>
        </Link>
        <ProductStoreMenu storeSlug={store.slug} storeName={store.name} />
      </div>
      <h1 className={styles.title}>{product.title}</h1>
      {product.rating !== null && product.reviewCount !== null ? (
        <a href="#reviews" className={styles.ratingRow}>
          <StarRating rating={product.rating} starSize={14} />
          <span className={styles.ratingsLink}>{formatCompactCount(product.reviewCount).toUpperCase()} ratings</span>
        </a>
      ) : null}
      {product.demandLabel ? <p className={styles.demandPill}>{product.demandLabel}</p> : null}
      <p className={styles.price}>
        <span>{formatMinorCurrencyAmount(product.price)}</span>
        {product.compareAtPrice ? <s className={styles.compareAtPrice}>{formatMinorCurrencyAmount(product.compareAtPrice)}</s> : null}
        {product.discountLabel ? <span className={styles.discountLabel}>{product.discountLabel}</span> : null}
      </p>
      <ProductPurchaseActions productSlug={product.slug} productTitle={product.title} storeSlug={store.slug} isInStock={product.isInStock} />
    </div>
  );
}
