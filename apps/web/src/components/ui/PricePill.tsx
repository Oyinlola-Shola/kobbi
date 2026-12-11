import type { ProductSummary } from "@/features/marketplace/types/marketplaceHomeTypes";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import styles from "./PricePill.module.css";

type PricePillProps = {
  product: ProductSummary;
  preferDiscountLabel?: boolean;
};

export function PricePill({ product, preferDiscountLabel = false }: PricePillProps) {
  if (preferDiscountLabel && product.discountLabel) {
    return <span className={`${styles.pill} ${styles.discount}`}>{product.discountLabel}</span>;
  }
  return <span className={styles.pill}>{formatMinorCurrencyAmount(product.price)}</span>;
}
