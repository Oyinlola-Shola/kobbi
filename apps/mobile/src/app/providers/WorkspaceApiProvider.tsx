import type { AdministratorManagementApi, CommunicationApi, DashboardApi } from '@kobbi/api-contracts';
import { createMockAdministratorManagementApi, createMockCommunicationWorkspace, createMockDashboardApi, demoCommunicationActors, mockDashboardApi } from '@kobbi/mock-catalog';
import { createContext, useContext, useState, type ReactNode } from 'react';

export type WorkspaceActor = 'buyer' | 'store' | 'admin' | 'superadmin';
export type WorkspaceApis = {
  mode: 'demo' | 'http';
  dashboardApi: DashboardApi;
  administrationDashboardApis: Record<'admin' | 'superadmin', DashboardApi>;
  communicationApis: Record<WorkspaceActor, CommunicationApi>;
  administratorApis: Record<'admin' | 'superadmin', AdministratorManagementApi>;
};

const WorkspaceApiContext = createContext<WorkspaceApis | null>(null);

export function createDemoWorkspaceApis(): WorkspaceApis {
  const workspace = createMockCommunicationWorkspace();
  return {
    mode: 'demo',
    dashboardApi: mockDashboardApi,
    administrationDashboardApis: {
      admin: createMockDashboardApi('admin'),
      superadmin: createMockDashboardApi('superadmin'),
    },
    communicationApis: {
      buyer: workspace.forActor(demoCommunicationActors.buyer),
      store: workspace.forActor(demoCommunicationActors.seller),
      admin: workspace.forActor(demoCommunicationActors.admin),
      superadmin: workspace.forActor(demoCommunicationActors.superadmin),
    },
    administratorApis: {
      admin: createMockAdministratorManagementApi('admin'),
      superadmin: createMockAdministratorManagementApi('superadmin'),
    },
  };
}

export function WorkspaceApiProvider({ children, apis }: { children: ReactNode; apis?: WorkspaceApis }) {
  const [resolvedApis] = useState(() => apis ?? createDemoWorkspaceApis());
  return <WorkspaceApiContext.Provider value={resolvedApis}>{children}</WorkspaceApiContext.Provider>;
}

export function useWorkspaceApis(): WorkspaceApis {
  const apis = useContext(WorkspaceApiContext);
  if (!apis) {
    throw new Error('Workspace screens require WorkspaceApiProvider.');
  }
  return apis;
}
