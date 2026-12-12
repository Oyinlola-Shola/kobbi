import { EmptyState } from "@/components/ui/EmptyState";
import styles from "./AccountPages.module.css";

export function SavedItemsPage() {
  return (
    <div className={styles.page}>
      <header>
        <h1 className={styles.title}>Saved items</h1>
        <p className={styles.lead}>Tap the heart on any product to keep it here for later.</p>
      </header>
      <div className={styles.panelCard}>
        <EmptyState
          illustration="saved"
          title="Nothing saved yet"
          body="Products you save from any store on Kobbi will appear here, so you can compare them and come back when you’re ready."
          action={{ label: "Explore products", href: "/categories/home" }}
        />
      </div>
    </div>
  );
}
