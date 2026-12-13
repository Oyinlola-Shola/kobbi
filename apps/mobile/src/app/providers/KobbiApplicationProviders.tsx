import type { KobbiCatalogApi, StoreAppearance } from '@kobbi/api-contracts';
import { createMockCatalogApi } from '@kobbi/mock-catalog';
import { useMemo, useState, type ReactNode } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import type { AuthenticationService } from '../../features/authentication/api/authenticationService';
import { createMockAuthenticationService } from '../../features/authentication/api/mockAuthenticationService';
import { createCartLineStore, type CartLineStore } from '../../features/carts/api/cartLineStore';
import { KobbiNavigationProvider } from '../navigation/NavigationContext';
import { AuthenticationSessionProvider, useAuthenticationSession } from './AuthenticationSessionProvider';
import { CartLineStoreProvider } from './CartLineStoreProvider';
import { CatalogApiProvider } from './CatalogApiProvider';
import { WorkspaceApiProvider, type WorkspaceApis } from './WorkspaceApiProvider';

type KobbiApplicationProvidersProperties = {
  children: ReactNode;
  catalogApi?: KobbiCatalogApi;
  authenticationService?: AuthenticationService;
  cartLineStore?: CartLineStore;
  workspaceApis?: WorkspaceApis;
};

function SessionCatalogApiProvider({ catalogApi, children }: { catalogApi?: KobbiCatalogApi; children: ReactNode }) {
  const { session } = useAuthenticationSession();
  const [appearanceOverrides] = useState(() => new Map<string, StoreAppearance>());
  const resolvedCatalogApi = useMemo(() => catalogApi ?? createMockCatalogApi(appearanceOverrides,
    () => session?.demoRole === 'store_owner' ? session.managedStoreSlugs : []), [catalogApi, appearanceOverrides, session]);
  return <CatalogApiProvider catalogApi={resolvedCatalogApi}>{children}</CatalogApiProvider>;
}

export function KobbiApplicationProviders({ children, catalogApi, authenticationService, cartLineStore, workspaceApis }: KobbiApplicationProvidersProperties) {
  const [resolvedAuthenticationService] = useState(() => {
    if (workspaceApis?.mode === 'http' && !authenticationService) {
      throw new Error('HTTP workspaces require an explicit authentication service.');
    }
    return authenticationService ?? createMockAuthenticationService();
  });
  const [resolvedCartLineStore] = useState(() => cartLineStore ?? createCartLineStore());
  return (
    <SafeAreaProvider>
      <AuthenticationSessionProvider authenticationService={resolvedAuthenticationService}>
        <SessionCatalogApiProvider catalogApi={catalogApi}>
          <CartLineStoreProvider cartLineStore={resolvedCartLineStore}>
            <WorkspaceApiProvider apis={workspaceApis}>
              <KobbiNavigationProvider>{children}</KobbiNavigationProvider>
            </WorkspaceApiProvider>
          </CartLineStoreProvider>
        </SessionCatalogApiProvider>
      </AuthenticationSessionProvider>
    </SafeAreaProvider>
  );
}
