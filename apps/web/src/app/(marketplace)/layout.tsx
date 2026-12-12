import type { ReactNode } from "react";
import { FloatingCartButton } from "@/components/layouts/FloatingCartButton";
import { MarketplaceFooter } from "@/components/layouts/MarketplaceFooter";
import { MarketplaceHeader } from "@/components/layouts/MarketplaceHeader";
import { mockMarketplaceCategories, mockSearchHints } from "@/features/discovery/mocks/mockMarketplaceCategories";
import styles from "./MarketplaceLayout.module.css";

export default function MarketplaceLayout({ children }: { children: ReactNode }) {
  return (
    <>
      <MarketplaceHeader categories={mockMarketplaceCategories} searchHints={mockSearchHints} />
      <div className={styles.pageBody}>{children}</div>
      <MarketplaceFooter />
      <FloatingCartButton />
    </>
  );
}
