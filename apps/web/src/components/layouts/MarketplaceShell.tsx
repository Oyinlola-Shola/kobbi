import type { ReactNode } from "react";
import { mockMarketplaceCategories, mockSearchHints } from "@/features/discovery/mocks/mockMarketplaceCategories";
import { FloatingCartButton } from "./FloatingCartButton";
import { MarketplaceFooter } from "./MarketplaceFooter";
import { MarketplaceHeader } from "./MarketplaceHeader";
import styles from "./MarketplaceShell.module.css";

export function MarketplaceShell({ children }: { children: ReactNode }) {
  return (
    <>
      <MarketplaceHeader categories={mockMarketplaceCategories} searchHints={mockSearchHints} />
      <div className={styles.pageBody}>{children}</div>
      <MarketplaceFooter />
      <FloatingCartButton />
    </>
  );
}
