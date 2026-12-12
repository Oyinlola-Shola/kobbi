import { MarketplaceHome } from "@/features/marketplace/components/MarketplaceHome";
import { loadHomeFeed, loadMarketplaceCategories } from "@/services/cachedCatalog";

export default async function MarketplaceHomePage() {
  const [home, categories] = await Promise.all([loadHomeFeed(), loadMarketplaceCategories()]);
  return <MarketplaceHome home={home} categories={categories} />;
}
