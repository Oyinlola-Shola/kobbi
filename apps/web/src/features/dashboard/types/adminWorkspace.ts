import type { AdminDashboardSection } from "@kobbi/api-contracts";
import type { AdminWorkspaceAction } from "../enums";

export type AdminInspectionSection = Extract<AdminDashboardSection, "verification" | "moderation" | "disputes" | "finance" | "audit">;

export type AdminInspectionGuidance = {
  action: AdminWorkspaceAction;
  unavailableReason: string;
  detailLimit: string;
};
