import type { ReactNode } from "react";
import { searchHints } from "@/constants/searchHints";
import { loadMarketplaceCategories } from "@/services/cachedCatalog";
import { FloatingCartButton } from "./FloatingCartButton";
import { MarketplaceFooter } from "./MarketplaceFooter";
import { MarketplaceHeader } from "./MarketplaceHeader";
import styles from "./MarketplaceShell.module.css";

export async function MarketplaceShell({ children }: { children: ReactNode }) {
  const categories = await loadMarketplaceCategories();
  return (
    <>
      <MarketplaceHeader categories={categories} searchHints={searchHints} />
      <div className={styles.pageBody}>{children}</div>
      <MarketplaceFooter />
      <FloatingCartButton />
    </>
  );
}
