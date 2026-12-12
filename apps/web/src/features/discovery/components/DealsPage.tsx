import { ProductCard } from "@/components/products/ProductCard";
import { EmptyState } from "@/components/ui/EmptyState";
import type { ProductSummary } from "@kobbi/api-contracts";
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
      {products.length === 0 ? <EmptyState illustration="search" title="No deals right now" body="Stores haven't marked anything down today. New deals land every week." action={{ label: "Keep browsing", href: "/" }} /> : null}
      <div className={styles.grid}>
        {products.map((product) => (
          <ProductCard key={product.id} product={product} width="100%" showsDiscountBadge />
        ))}
      </div>
    </main>
  );
}
