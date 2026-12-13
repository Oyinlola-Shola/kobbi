import type { Metadata } from "next";
import type { BuyerDashboardSection } from "@kobbi/api-contracts";
import { DashboardPage } from "@/features/dashboard/components/DashboardPage";

export const metadata: Metadata = { title: "Buyer dashboard" };

const sections: BuyerDashboardSection[] = ["overview", "orders", "tracking", "activity", "messages"];

export default async function BuyerDashboardRoute({ searchParams }: PageProps<"/account/dashboard">) {
  const { view, conversation } = await searchParams;
  const section = typeof view === "string" && sections.includes(view as BuyerDashboardSection) ? (view as BuyerDashboardSection) : "overview";
  return <DashboardPage request={{ role: "buyer", section }} conversationId={typeof conversation === "string" ? conversation : undefined} />;
}
