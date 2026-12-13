import type { DashboardCapability, DashboardEntry, DashboardMetric, DashboardSection } from "@kobbi/api-contracts";

export function countMetric(label: string, count: number, description: string): DashboardMetric {
  return { label, value: { kind: "count", count }, description };
}

export function moneyMetric(label: string, amountMinor: number, description: string): DashboardMetric {
  return { label, value: { kind: "money", amount: { amountMinor, currency: "NGN" } }, description };
}

export function dashboardEntry(
  id: string,
  reference: string,
  title: string,
  subtitle: string,
  status: string,
  statusLabel: string,
  updatedAt: string,
  detail: string,
  amountMinor: number | null = null,
): DashboardEntry {
  return {
    id,
    reference,
    title,
    subtitle,
    status,
    statusLabel,
    updatedAt,
    detail,
    amount: amountMinor === null ? null : { amountMinor, currency: "NGN" },
  };
}

export function dashboardCapabilities(sections: readonly (readonly [DashboardSection, string])[]): DashboardCapability[] {
  return sections.map(([section, label]) => ({ section, label, enabled: true }));
}
