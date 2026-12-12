import { mockMarketplaceCategories } from "@/features/discovery/mocks/mockMarketplaceCategories";
import { MarketplaceHome } from "@/features/marketplace/components/MarketplaceHome";
import { marketplaceHomeMock } from "@/features/marketplace/mocks/marketplaceHomeMock";

export default function MarketplaceHomePage() {
  return <MarketplaceHome home={marketplaceHomeMock} categories={mockMarketplaceCategories} />;
}
