import type { Metadata } from "next";
import { DealsPage } from "@/features/discovery/components/DealsPage";
import { loadDeals } from "@/services/cachedCatalog";

export const metadata: Metadata = { title: "Deals" };

export default async function MarketplaceDealsPage() {
  return <DealsPage products={await loadDeals()} />;
}
