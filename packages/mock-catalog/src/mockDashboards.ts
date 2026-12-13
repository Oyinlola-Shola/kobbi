import type { AdministratorRole, AdministrationPermission, DashboardApi, DashboardReadRequest } from "@kobbi/api-contracts";
import { readMockAdminDashboard } from "./mockAdminDashboard";
import { readMockBuyerDashboard } from "./mockBuyerDashboard";
import { readMockStoreDashboard } from "./mockStoreDashboard";
import { demoCommunicationActors } from "./communicationSeed";
import { administrationPermissions } from "@kobbi/api-contracts";

export { MockDashboardAccessError } from "./mockStoreDashboard";

export function createMockDashboardApi(
  role: AdministratorRole = "superadmin",
  permissions?: AdministrationPermission[],
): DashboardApi {
  const selectedPermissions = role === "superadmin"
    ? [...administrationPermissions]
    : Array.from(new Set((permissions ?? demoCommunicationActors.admin.permissions ?? [])
        .filter((permission) => administrationPermissions.includes(permission))));

  return {
    async readDashboard(request: DashboardReadRequest) {
      if (request.role === "buyer") {
        return readMockBuyerDashboard(request.section);
      }
      if (request.role === "store") {
        return readMockStoreDashboard(request.storeSlug, request.section);
      }
      return readMockAdminDashboard(request.section, role, selectedPermissions);
    },
  };
}

export const mockDashboardApi = createMockDashboardApi();
