import type { ReactNode } from "react";
import { MarketplaceFooter } from "@/components/layouts/MarketplaceFooter";
import { MarketplaceHeader } from "@/components/layouts/MarketplaceHeader";
import { mockCartItemCount, mockMarketplaceCategories, mockSearchHints } from "@/features/marketplace/mocks/mockMarketplaceNavigation";

export default function MarketplaceLayout({ children }: { children: ReactNode }) {
  return (
    <>
      <MarketplaceHeader categories={mockMarketplaceCategories} searchHints={mockSearchHints} cartItemCount={mockCartItemCount} />
      {children}
      <MarketplaceFooter />
    </>
  );
}
