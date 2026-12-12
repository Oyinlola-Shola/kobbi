import type { ProductSummary } from "@/features/products/types/productTypes";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import styles from "./PricePill.module.css";

type PricePillProps = {
  product: ProductSummary;
  prefersDiscountLabel?: boolean;
};

export function PricePill({ product, prefersDiscountLabel = false }: PricePillProps) {
  if (prefersDiscountLabel && product.discountLabel) {
    return <span className={`${styles.pill} ${styles.sale}`}>{product.discountLabel}</span>;
  }
  return <span className={styles.pill}>{formatMinorCurrencyAmount(product.price)}</span>;
}
