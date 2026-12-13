import type { Metadata } from "next";
import type { AdminDashboardSection, AdministratorRole } from "@kobbi/api-contracts";
import { catalogDataSource } from "@/config/apiConfiguration";
import { DashboardPage } from "@/features/dashboard/components/DashboardPage";

export const metadata: Metadata = { title: "Administration" };

const sections: AdminDashboardSection[] = ["overview", "verification", "moderation", "disputes", "finance", "audit", "activity", "access", "messages"];

export default async function AdministrationDashboardRoute({ searchParams }: PageProps<"/administration">) {
  const { view, demoRole } = await searchParams;
  const section = typeof view === "string" && sections.includes(view as AdminDashboardSection) ? (view as AdminDashboardSection) : "overview";
  const administratorRole: AdministratorRole = catalogDataSource === "mock" && demoRole === "superadmin" ? "superadmin" : "admin";
  return <DashboardPage request={{ role: "admin", section }} demoAdminRole={administratorRole} />;
}
