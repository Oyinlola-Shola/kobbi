import Image from "next/image";
import Link from "next/link";
import type { CSSProperties } from "react";
import type { ProductSummary } from "@kobbi/api-contracts";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { PricePill } from "../ui/PricePill";
import { SaveProductButton } from "../ui/SaveProductButton";
import { StarRating } from "../ui/StarRating";
import styles from "./ProductCard.module.css";
import { productPath } from "@/utils/productPath";

type ProductCardProps = {
  product: ProductSummary;
  width?: number | string;
  showsDiscountBadge?: boolean;
};

export function ProductCard({ product, width = 192, showsDiscountBadge = false }: ProductCardProps) {
  const productHref = productPath(product);
  const cardStyle = { "--product-card-width": typeof width === "number" ? `${width}px` : width } as CSSProperties;

  return (
    <article className={styles.card} style={cardStyle}>
      <div className={styles.media} data-reveals-save-button>
        <Link href={productHref} tabIndex={-1} aria-hidden="true" className={styles.mediaLink}>
          <Image src={product.imageUrl} alt="" fill sizes="(max-width: 767px) 50vw, 280px" className={styles.image} />
        </Link>
        {showsDiscountBadge && product.discountLabel ? <PricePill product={product} prefersDiscountLabel /> : null}
        <SaveProductButton productTitle={product.title} />
      </div>
      <Link href={productHref} className={styles.details}>
        <p className={styles.storeName}>{product.isSponsored ? <span className={styles.sponsored}>Sponsored · </span> : null}{product.storeName}</p>
        <h3 className={styles.title}>{product.title}</h3>
        {product.rating !== null && product.reviewCount !== null ? <StarRating rating={product.rating} reviewCount={product.reviewCount} /> : null}
        <p className={styles.prices}>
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
