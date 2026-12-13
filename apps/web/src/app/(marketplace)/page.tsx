import { MarketplaceHome } from "@/features/marketplace/components/MarketplaceHome";
import { loadHomeFeed, loadMarketplaceCategories } from "@/services/cachedCatalog";
import { siteUrl } from "@/features/seo/metadata";

export const metadata = { alternates: { canonical: siteUrl("/") } };

export default async function MarketplaceHomePage() {
  const [home, categories] = await Promise.all([loadHomeFeed(), loadMarketplaceCategories()]);
  return <MarketplaceHome home={home} categories={categories} />;
}
