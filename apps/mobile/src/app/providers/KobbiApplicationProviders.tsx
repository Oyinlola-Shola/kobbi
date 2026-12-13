import type { KobbiCatalogApi } from '@kobbi/api-contracts';
import { createMockCatalogApi } from '@kobbi/mock-catalog';
import { useState, type ReactNode } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import type { AuthenticationService } from '../../features/authentication/api/authenticationService';
import { createMockAuthenticationService } from '../../features/authentication/api/mockAuthenticationService';
import { createCartLineStore, type CartLineStore } from '../../features/carts/api/cartLineStore';
import { KobbiNavigationProvider } from '../navigation/NavigationContext';
import { AuthenticationSessionProvider } from './AuthenticationSessionProvider';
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

export function KobbiApplicationProviders({ children, catalogApi, authenticationService, cartLineStore, workspaceApis }: KobbiApplicationProvidersProperties) {
  const [resolvedCatalogApi] = useState(() => catalogApi ?? createMockCatalogApi());
  const [resolvedAuthenticationService] = useState(() => {
    if (workspaceApis?.mode === 'http' && !authenticationService) {
      throw new Error('HTTP workspaces require an explicit authentication service.');
    }
    return authenticationService ?? createMockAuthenticationService();
  });
  const [resolvedCartLineStore] = useState(() => cartLineStore ?? createCartLineStore());
  return (
    <SafeAreaProvider>
      <CatalogApiProvider catalogApi={resolvedCatalogApi}>
        <AuthenticationSessionProvider authenticationService={resolvedAuthenticationService}>
          <CartLineStoreProvider cartLineStore={resolvedCartLineStore}>
            <WorkspaceApiProvider apis={workspaceApis}>
              <KobbiNavigationProvider>{children}</KobbiNavigationProvider>
            </WorkspaceApiProvider>
          </CartLineStoreProvider>
        </AuthenticationSessionProvider>
      </CatalogApiProvider>
    </SafeAreaProvider>
  );
}
