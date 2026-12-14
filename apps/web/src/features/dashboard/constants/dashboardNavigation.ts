import type { DashboardRole, DashboardSection } from "@kobbi/api-contracts";

export const dashboardRoleLabels: Record<DashboardRole, string> = {
  buyer: "Buyer space",
  store: "Store desk",
  admin: "Operations",
};

export const buyerDashboardSections: DashboardSection[] = ["overview", "orders", "tracking", "activity", "messages"];
export const storeDashboardSections: DashboardSection[] = ["overview", "orders", "catalog", "finance", "team", "appearance", "messages"];
export const adminDashboardSections: DashboardSection[] = ["overview", "verification", "moderation", "disputes", "finance", "audit", "activity", "access", "messages"];
