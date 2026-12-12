import type { Metadata } from "next";
import { DealsPage } from "@/features/discovery/components/DealsPage";
import { listAllMockProducts } from "@/features/products/api/getMockProducts";

export const metadata: Metadata = { title: "Deals" };

export default function MarketplaceDealsPage() {
  return <DealsPage products={listAllMockProducts().filter((product) => product.compareAtPrice !== null)} />;
}
