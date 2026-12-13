import type { Metadata } from "next";
import type { StoreDashboardSection } from "@kobbi/api-contracts";
import { DashboardPage } from "@/features/dashboard/components/DashboardPage";

export const metadata: Metadata = { title: "Store dashboard" };

const sections: StoreDashboardSection[] = ["overview", "orders", "catalog", "finance", "team", "appearance", "messages"];

export default async function StoreDashboardRoute({
  params,
  searchParams,
}: PageProps<"/seller/stores/[storeSlug]/dashboard">) {
  const [{ storeSlug }, { view }] = await Promise.all([params, searchParams]);
  const section = typeof view === "string" && sections.includes(view as StoreDashboardSection) ? (view as StoreDashboardSection) : "overview";
  return <DashboardPage request={{ role: "store", storeSlug, section }} />;
}
