import Image from "next/image";
import Link from "next/link";
import type { ProductSummary } from "@/features/marketplace/types/marketplaceHomeTypes";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { SaveProductButton } from "../ui/SaveProductButton";
import { StarRating } from "../ui/StarRating";
import styles from "./ProductCard.module.css";

type ProductCardProps = {
  product: ProductSummary;
};

export function ProductCard({ product }: ProductCardProps) {
  const productHref = `/products/${product.slug}`;

  return (
    <article className={styles.card}>
      <div className={styles.media}>
        <Link href={productHref} tabIndex={-1} aria-hidden="true" className={styles.mediaLink}>
          <Image src={product.imageUrl} alt="" fill sizes="(max-width: 767px) 45vw, 190px" className={styles.image} />
        </Link>
        {product.discountLabel ? <span className={styles.discountBadge}>{product.discountLabel}</span> : null}
        <SaveProductButton productTitle={product.title} className={styles.saveButton} />
      </div>
      <Link href={productHref} className={styles.details}>
        <p className={styles.storeName}>{product.isSponsored ? <span className={styles.sponsored}>Sponsored · </span> : null}{product.storeName}</p>
        <h3 className={styles.title}>{product.title}</h3>
        {product.rating !== null && product.reviewCount !== null ? <StarRating rating={product.rating} reviewCount={product.reviewCount} /> : null}
        <p className={styles.price}>
          <span>{formatMinorCurrencyAmount(product.price)}</span>
          {product.compareAtPrice ? (
            <s className={styles.compareAtPrice}>
              <span className="visually-hidden">Original price </span>
              {formatMinorCurrencyAmount(product.compareAtPrice)}
            </s>
          ) : null}
        </p>
      </Link>
    </article>
  );
}
