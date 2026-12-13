import type { ActivityEvent, AdministratorManagementApi, AdministratorRole } from "@kobbi/api-contracts";
import { administratorEndpoints } from "@kobbi/api-contracts";
import { createMockAdministratorManagementApi, MockCatalogAccessError } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "@/services/apiClient";
import { readMockSessionAccount } from "@/services/mockAuthenticationApi";

const httpAdministratorManagementApi: AdministratorManagementApi = {
  async getAccess() {
    return (await requestKobbiApi<Awaited<ReturnType<AdministratorManagementApi["getAccess"]>>>(administratorEndpoints.access)).data;
  },
  async listAdministrators() {
    return (await requestKobbiApi<Awaited<ReturnType<AdministratorManagementApi["listAdministrators"]>>>(administratorEndpoints.accounts)).data;
  },
  async createAdministrator(request) {
    return (await requestKobbiApi<Awaited<ReturnType<AdministratorManagementApi["createAdministrator"]>>>(
      administratorEndpoints.accounts,
      { method: "POST", body: JSON.stringify(request) },
    )).data;
  },
  async updateAdministratorPermissions(administratorId, permissions) {
    return (await requestKobbiApi<Awaited<ReturnType<AdministratorManagementApi["updateAdministratorPermissions"]>>>(
      administratorEndpoints.permissions(administratorId),
      { method: "PATCH", body: JSON.stringify({ permissions }) },
    )).data;
  },
  async getAuditLog() {
    return (await requestKobbiApi<ActivityEvent[]>(administratorEndpoints.audit)).data;
  },
};

export function createAdministratorManagementApi(): AdministratorManagementApi {
  const mockApis = new Map<AdministratorRole, AdministratorManagementApi>();
  function authenticatedMockApi() {
    const account = readMockSessionAccount();
    if (!account) {
      throw new MockCatalogAccessError(401);
    }
    if (account.role !== "admin" && account.role !== "superadmin") {
      throw new MockCatalogAccessError(403);
    }
    const existing = mockApis.get(account.role);
    if (existing) {
      return existing;
    }
    const api = createMockAdministratorManagementApi(account.role);
    mockApis.set(account.role, api);
    return api;
  }
  return catalogDataSource === "mock" ? {
    getAccess: async () => authenticatedMockApi().getAccess(),
    listAdministrators: async () => authenticatedMockApi().listAdministrators(),
    createAdministrator: async request => authenticatedMockApi().createAdministrator(request),
    updateAdministratorPermissions: async (id, permissions) => authenticatedMockApi().updateAdministratorPermissions(id, permissions),
    getAuditLog: async () => authenticatedMockApi().getAuditLog(),
  } : httpAdministratorManagementApi;
}
