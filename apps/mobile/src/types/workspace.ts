import type { AdministratorManagementApi, CommunicationApi, CommunicationEvent, DashboardApi } from '@kobbi/api-contracts';

export type WorkspaceActor = 'buyer' | 'store' | 'admin' | 'superadmin';

export type WorkspaceApis = {
  mode: 'demo' | 'http';
  dashboardApi: DashboardApi;
  administrationDashboardApis: Record<'admin' | 'superadmin', DashboardApi>;
  communicationApis: Record<WorkspaceActor, CommunicationApi>;
  administratorApis: Record<'admin' | 'superadmin', AdministratorManagementApi>;
};

export type WorkspaceHttpConfiguration = {
  apiOrigin: string;
  getAccessToken: () => Promise<string | null>;
  fetchImplementation?: typeof fetch;
};

export type AuthenticatedCommunicationTransport = {
  subscribe: (listener: (event: CommunicationEvent) => void) => () => void;
};

export type HttpWorkspaceConfiguration = WorkspaceHttpConfiguration & {
  authenticatedEvents?: AuthenticatedCommunicationTransport;
};
