import type { AuthenticatedUser } from "@kobbi/api-contracts";
import { mockLoginAccounts } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";

export function readAuthenticatedUserDashboardPath(user: AuthenticatedUser): string {
  return catalogDataSource === "mock"
    ? mockLoginAccounts.find((account) => account.id === user.id)?.dashboardPath ?? "/account/dashboard"
    : "/account/dashboard";
}
