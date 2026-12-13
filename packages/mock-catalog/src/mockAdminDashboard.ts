import type {
  AdminDashboardSection,
  AdministratorRole,
  AdministrationPermission,
  DashboardEntry,
  DashboardReadModel,
} from "@kobbi/api-contracts";
import { countMetric, dashboardCapabilities, dashboardEntry, moneyMetric } from "./dashboardFixtures";
import { demoCommunicationActors } from "./communicationSeed";

const sections = [
  ["overview", "Overview"],
  ["verification", "Store verification"],
  ["moderation", "Moderation"],
  ["disputes", "Disputes"],
  ["finance", "Finance"],
  ["audit", "Audit trail"],
  ["activity", "Admin activity"],
  ["access", "Roles and permissions"],
  ["messages", "Messages"],
] as const;

const entries: Record<AdminDashboardSection, DashboardEntry[]> = {
  overview: [
    dashboardEntry("admin-verification-1", "VR-901", "Adire House", "Store verification · submitted today", "pending_review", "Pending review", "2026-12-13T08:20:00Z", "Review the submitted business details and documents. This demo does not approve or reject stores."),
    dashboardEntry("admin-moderation-1", "MD-314", "Product listing report", "Marketplace safety · 2 reports", "needs_review", "Needs review", "2026-12-12T14:10:00Z", "Two reports are attached to this sample listing. No moderation action is available here."),
    dashboardEntry("admin-dispute-1", "DP-088", "Delivery not received", "Order KB-1971 · buyer and seller", "open", "Open", "2026-12-11T11:45:00Z", "The case includes a carrier scan and messages from both parties. No resolution is made in this demo."),
  ],
  verification: [
    dashboardEntry("admin-verification-1", "VR-901", "Adire House", "Submitted business profile", "pending_review", "Pending review", "2026-12-13T08:20:00Z", "Review the submitted business details and documents. This demo does not approve or reject stores."),
    dashboardEntry("admin-verification-2", "VR-896", "North Star Ceramics", "Updated identity documents", "needs_information", "More information needed", "2026-12-12T09:35:00Z", "The sample application is waiting for additional seller information."),
  ],
  moderation: [
    dashboardEntry("admin-moderation-1", "MD-314", "Product listing report", "Marketplace safety · 2 reports", "needs_review", "Needs review", "2026-12-12T14:10:00Z", "Two reports are attached to this sample listing. No moderation action is available here."),
    dashboardEntry("admin-moderation-2", "MD-307", "Store profile report", "Marketplace safety · 1 report", "in_review", "In review", "2026-12-10T12:30:00Z", "The sample report has been assigned for review. No moderation action is available here."),
  ],
  disputes: [
    dashboardEntry("admin-dispute-1", "DP-088", "Delivery not received", "Order KB-1971 · buyer and seller", "open", "Open", "2026-12-11T11:45:00Z", "The case includes a carrier scan and messages from both parties. No resolution is made in this demo.", 12500000),
    dashboardEntry("admin-dispute-2", "DP-083", "Item arrived damaged", "Order KB-1920 · awaiting evidence", "awaiting_evidence", "Awaiting evidence", "2026-12-09T16:05:00Z", "The seller and buyer have been asked for evidence. This demo cannot change the case status."),
  ],
  finance: [
    dashboardEntry("admin-finance-1", "LG-1812", "Escrow release recorded", "Order KB-1927 · verified receipt", "posted", "Posted", "2026-12-12T15:40:00Z", "This sample ledger row is read-only and represents an immutable posted record.", 7850000),
    dashboardEntry("admin-finance-2", "LG-1808", "Funds remain protected", "Order KB-1918 · delivery in progress", "held", "Held in escrow", "2026-12-12T10:10:00Z", "Funds are held until delivery is confirmed; this dashboard cannot release them.", 4200000),
  ],
  audit: [
    dashboardEntry("admin-audit-1", "AU-8021", "Store verification viewed", "Admin review activity", "recorded", "Recorded", "2026-12-13T08:25:00Z", "A sample audit entry records who viewed the verification queue."),
    dashboardEntry("admin-audit-2", "AU-8017", "Dispute evidence added", "Order KB-1971", "recorded", "Recorded", "2026-12-12T16:55:00Z", "A sample audit entry records a new item of evidence."),
  ],
  activity: [
    dashboardEntry("admin-activity-1", "UA-5521", "Verification case opened", "Mina Adeyemi · Store reviewer", "recorded", "Recorded", "2026-12-13T08:25:00Z", "The reviewer opened verification case VR-901. This event is part of the demo audit trail."),
    dashboardEntry("admin-activity-2", "UA-5518", "Dispute evidence viewed", "Tomi Adebayo · Support reviewer", "recorded", "Recorded", "2026-12-12T16:55:00Z", "The reviewer viewed evidence for dispute DP-088. This event is part of the demo audit trail."),
  ],
  access: [
    dashboardEntry("admin-role-1", "ROLE-01", "Platform superadmin", "Ada Okoro · selected permissions: all administration areas", "active", "Demo role", "2026-12-01T10:00:00Z", "This sample role can manage admin accounts and assign selected permissions. Admin creation and permission changes are not connected in this demo."),
    dashboardEntry("admin-role-2", "ROLE-02", "Marketplace reviewer", "Mina Adeyemi · verification, moderation and audit read", "active", "Demo role", "2026-12-02T10:30:00Z", "Standard admins cannot create admins, assign roles or grant superadmin privileges. A live API must enforce this boundary."),
    dashboardEntry("admin-role-3", "ROLE-03", "Support reviewer", "Tomi Adebayo · disputes and order read", "active", "Demo role", "2026-12-03T11:15:00Z", "This permission set is limited to dispute and order review. No access changes can be made from this screen."),
  ],
  messages: [],
};

const sectionContent: Record<AdminDashboardSection, { heading: string; description: string }> = {
  overview: { heading: "Marketplace operations", description: "Work queues across trust, safety and financial records." },
  verification: { heading: "Store verification", description: "Read submitted applications and their current review state." },
  moderation: { heading: "Moderation queue", description: "Inspect reports raised against marketplace content." },
  disputes: { heading: "Disputes", description: "Read open cases and evidence status." },
  finance: { heading: "Finance records", description: "Inspect ledger entries and protected escrow balances." },
  audit: { heading: "Audit trail", description: "Review a sample of recorded administrative activity." },
  activity: { heading: "Admin activity", description: "Review who accessed operational records and which role they held." },
  access: { heading: "Roles and permissions", description: "Demo superadmin view. Role management is read-only; only superadmins can create admins or assign selected permissions." },
  messages: { heading: "Messages", description: "Reply as your selected demo administrator. Each message displays its sender's name and role." },
};

export class MockAdministratorDashboardAccessError extends Error {
  readonly httpStatusCode = 403;

  constructor() {
    super("This demo administrator does not have permission to read this dashboard section.");
  }
}

const sectionPermissions: Partial<Record<AdminDashboardSection, AdministrationPermission>> = {
  verification: "stores.view",
  moderation: "moderation.manage",
  disputes: "disputes.resolve",
  finance: "finance.view",
  audit: "audit.view",
  activity: "audit.view",
  messages: "support.reply",
};

const overviewPermissions: Record<string, AdministrationPermission> = {
  "admin-verification-1": "stores.view",
  "admin-moderation-1": "moderation.manage",
  "admin-dispute-1": "disputes.resolve",
};

export function readMockAdminDashboard(
  section: AdminDashboardSection,
  role: AdministratorRole = "superadmin",
  assignedPermissions: AdministrationPermission[] = [...(demoCommunicationActors.admin.permissions ?? [])],
): DashboardReadModel {
  const permissions = assignedPermissions;
  const permissionForSection = sectionPermissions[section];
  const enabled = section === "access"
    ? role === "superadmin"
    : role === "superadmin" || permissionForSection === undefined || permissions.includes(permissionForSection);
  if (!enabled) {
    throw new MockAdministratorDashboardAccessError();
  }
  const content = sectionContent[section];
  const metrics = [
    countMetric("Assigned permissions", role === "superadmin" ? 7 : permissions.length, "Permissions available to this administrator"),
  ];
  if (role === "superadmin" || permissions.includes("disputes.resolve")) {
    metrics.push(countMetric("Open disputes", 3, "Cases without a recorded resolution"));
  }
  if (role === "superadmin" || permissions.includes("finance.view")) {
    metrics.push(moneyMetric("Escrow held", 42850000, "Protected funds across the sample orders"));
  }
  const capabilities = dashboardCapabilities(sections).map((capability) => {
    const sectionKey = capability.section as AdminDashboardSection;
    const requiredPermission = sectionPermissions[sectionKey];
    const canRead = capability.section === "access"
      ? role === "superadmin"
      : role === "superadmin" || requiredPermission === undefined || permissions.includes(requiredPermission);
    return { ...capability, enabled: canRead };
  });
  const visibleEntries = section === "overview"
    ? entries.overview.filter((entry) => {
        const requiredPermission = overviewPermissions[entry.id];
        return role === "superadmin" || (requiredPermission !== undefined && permissions.includes(requiredPermission));
      })
    : entries[section];
  return {
    role: "admin",
    section,
    heading: content.heading,
    description: content.description,
    dataMode: "demo",
    metrics,
    entries: visibleEntries,
    capabilities,
  };
}
