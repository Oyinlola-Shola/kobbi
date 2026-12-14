import { createMockAdministratorManagementApi, createMockCommunicationWorkspace, createMockDashboardApi, demoCommunicationActors, mockDashboardApi } from '@kobbi/mock-catalog';
import { createContext, useContext, useState, type ReactNode } from 'react';

import { MissingProviderError } from '../../errors';
import type { WorkspaceApis } from '../../types';
import { SellerProductsProvider } from '../../features/catalog/api';

export type { WorkspaceActor, WorkspaceApis } from '../../types';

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
  return <WorkspaceApiContext.Provider value={resolvedApis}><SellerProductsProvider mode={resolvedApis.mode}>{children}</SellerProductsProvider></WorkspaceApiContext.Provider>;
}

export function useWorkspaceApis(): WorkspaceApis {
  const apis = useContext(WorkspaceApiContext);
  if (!apis) {
    throw new MissingProviderError('WorkspaceApiProvider');
  }
  return apis;
}
