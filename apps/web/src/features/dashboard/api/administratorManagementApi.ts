import type { ActivityEvent, AdministratorManagementApi, AdministratorRole } from "@kobbi/api-contracts";
import { administratorEndpoints } from "@kobbi/api-contracts";
import { createMockAdministratorManagementApi } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "@/services/apiClient";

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

export function createAdministratorManagementApi(role: AdministratorRole): AdministratorManagementApi {
  return catalogDataSource === "mock" ? createMockAdministratorManagementApi(role) : httpAdministratorManagementApi;
}
