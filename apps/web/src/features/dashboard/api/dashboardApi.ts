import type { AdministratorRole, AdministrationPermission, DashboardApi, DashboardReadModel } from "@kobbi/api-contracts";
import { dashboardEndpoint } from "@kobbi/api-contracts";
import { createMockDashboardApi, MockCatalogAccessError } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "@/services/apiClient";
import { readMockSessionAccount } from "@/services/mockAuthenticationApi";

const httpDashboardApi: DashboardApi = {
  async readDashboard(request) {
    const response = await requestKobbiApi<DashboardReadModel>(dashboardEndpoint(request));
    return response.data;
  },
};

export function createDashboardApi(role: AdministratorRole = "superadmin", permissions?: AdministrationPermission[]): DashboardApi {
  return catalogDataSource === "mock" ? {
    async readDashboard(request) {
      const account = readMockSessionAccount();
      if (!account) {
        throw new MockCatalogAccessError(401);
      }
      if ((request.role === "store" && !account.managedStoreSlugs.includes(request.storeSlug)) ||
        (request.role === "admin" && account.role !== "admin" && account.role !== "superadmin")) {
        throw new MockCatalogAccessError(403);
      }
      return createMockDashboardApi(account.role === "superadmin" ? "superadmin" : "admin", permissions).readDashboard(request);
    },
  } : httpDashboardApi;
}

export const dashboardApi = createDashboardApi();
