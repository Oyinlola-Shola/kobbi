import type { AdministratorRole, AdministrationPermission, DashboardApi, DashboardReadModel } from "@kobbi/api-contracts";
import { dashboardEndpoint } from "@kobbi/api-contracts";
import { createMockDashboardApi } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "@/services/apiClient";

const httpDashboardApi: DashboardApi = {
  async readDashboard(request) {
    const response = await requestKobbiApi<DashboardReadModel>(dashboardEndpoint(request));
    return response.data;
  },
};

export function createDashboardApi(role: AdministratorRole = "superadmin", permissions?: AdministrationPermission[]): DashboardApi {
  return catalogDataSource === "mock" ? createMockDashboardApi(role, permissions) : httpDashboardApi;
}

export const dashboardApi = createDashboardApi();
