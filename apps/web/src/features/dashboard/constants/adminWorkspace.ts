import { AdminWorkspaceAction } from "../enums";
import type { AdminInspectionGuidance, AdminInspectionSection } from "../types";

export const adminInspectionGuidance: Record<AdminInspectionSection, AdminInspectionGuidance> = {
  verification: {
    action: AdminWorkspaceAction.Verification,
    unavailableReason: "Approving, rejecting, or requesting information is not connected.",
    detailLimit: "Application documents and business details are not available in this view.",
  },
  moderation: {
    action: AdminWorkspaceAction.Moderation,
    unavailableReason: "Taking action on reports or listings is not connected.",
    detailLimit: "Reported content and individual reports are not available in this view.",
  },
  disputes: {
    action: AdminWorkspaceAction.Dispute,
    unavailableReason: "Changing case status or issuing a resolution is not connected.",
    detailLimit: "Evidence, messages, and full order details are not available in this view.",
  },
  finance: {
    action: AdminWorkspaceAction.Finance,
    unavailableReason: "Releases, refunds, and other financial changes are not available here.",
    detailLimit: "Full ledger postings and transaction details are not available in this view.",
  },
  audit: {
    action: AdminWorkspaceAction.Audit,
    unavailableReason: "Audit records are read-only and cannot be changed here.",
    detailLimit: "Additional actor and event details are not available in this view.",
  },
};

export const previewOverviewSections: Record<string, AdminInspectionSection> = {
  "admin-verification-1": "verification",
  "admin-moderation-1": "moderation",
  "admin-dispute-1": "disputes",
};

export function isAdminInspectionSection(section: string): section is AdminInspectionSection {
  return Object.hasOwn(adminInspectionGuidance, section);
}
