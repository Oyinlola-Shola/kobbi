import type {
  AdminDashboardSection,
  BuyerDashboardSection,
  DashboardReadModel,
  DashboardReadRequest,
  StoreDashboardSection,
} from "./dashboards";

export const dashboardEndpoints = {
  buyer: (section: BuyerDashboardSection) => `/users/me/dashboard?view=${encodeURIComponent(section)}`,
  store: (storeSlug: string, section: StoreDashboardSection) =>
    `/seller/stores/${encodeURIComponent(storeSlug)}/dashboard?view=${encodeURIComponent(section)}`,
  admin: (section: AdminDashboardSection) => `/administration/dashboard?view=${encodeURIComponent(section)}`,
} as const;

export function dashboardEndpoint(request: DashboardReadRequest): string {
  if (request.role === "buyer") {
    return dashboardEndpoints.buyer(request.section);
  }
  if (request.role === "store") {
    return dashboardEndpoints.store(request.storeSlug, request.section);
  }
  return dashboardEndpoints.admin(request.section);
}

export type DashboardApi = {
  readDashboard: (request: DashboardReadRequest) => Promise<DashboardReadModel>;
};
