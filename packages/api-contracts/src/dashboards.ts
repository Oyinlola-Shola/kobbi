import type { MinorCurrencyAmount } from "@kobbi/shared-types";
import type { DashboardOrderItem } from "./dashboardOrderItem";

export type DashboardRole = "buyer" | "store" | "admin";

export type BuyerDashboardSection = "overview" | "orders" | "tracking" | "activity" | "messages";
export type StoreDashboardSection = "overview" | "orders" | "catalog" | "finance" | "team" | "appearance" | "messages";
export type AdminDashboardSection = "overview" | "verification" | "moderation" | "disputes" | "finance" | "audit" | "activity" | "access" | "messages";
export type DashboardSection = BuyerDashboardSection | StoreDashboardSection | AdminDashboardSection;

export type DashboardReadRequest =
  | { role: "buyer"; section: BuyerDashboardSection }
  | { role: "store"; storeSlug: string; section: StoreDashboardSection }
  | { role: "admin"; section: AdminDashboardSection };

export type DashboardMetric = {
  label: string;
  value: { kind: "count"; count: number } | { kind: "money"; amount: MinorCurrencyAmount };
  description: string;
};

export type DashboardEntry = {
  id: string;
  reference: string;
  title: string;
  subtitle: string;
  status: string;
  statusLabel: string;
  updatedAt: string;
  amount: MinorCurrencyAmount | null;
  detail: string;
  orderItems?: DashboardOrderItem[];
};

export type DashboardCapability = {
  section: DashboardSection;
  label: string;
  enabled: boolean;
};

export type DashboardReadModel = {
  role: DashboardRole;
  section: DashboardSection;
  heading: string;
  description: string;
  dataMode: "demo" | "live";
  metrics: DashboardMetric[];
  entries: DashboardEntry[];
  capabilities: DashboardCapability[];
};
