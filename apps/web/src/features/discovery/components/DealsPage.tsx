import { ProductCard } from "@/components/products/ProductCard";
import type { ProductSummary } from "@/features/products/types/productTypes";
import styles from "./DealsPage.module.css";

type DealsPageProps = {
  products: ProductSummary[];
};

export function DealsPage({ products }: DealsPageProps) {
  return (
    <main className={styles.page}>
      <header className={styles.header}>
        <h1 className={styles.title}>Deals</h1>
        <p className={styles.subtitle}>Price drops from independent stores across Kobbi.</p>
      </header>
      <div className={styles.grid}>
        {products.map((product) => (
          <ProductCard key={product.id} product={product} width="100%" showsDiscountBadge />
        ))}
      </div>
    </main>
  );
}
