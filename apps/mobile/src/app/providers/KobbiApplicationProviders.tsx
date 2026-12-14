import type { ExploreFeedApi, KobbiCatalogApi, ReviewRemindersApi, StoreAppearance } from '@kobbi/api-contracts';
import { createMockCatalogApi } from '@kobbi/mock-catalog';
import { useMemo, useState, type ReactNode } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import type { AuthenticationService } from '../../features/authentication/api/authenticationService';
import { createMockAuthenticationService } from '../../features/authentication/api/mockAuthenticationService';
import { createCartLineStore, type CartLineStore } from '../../features/carts/api/cartLineStore';
import { DiscoveryPreferencesProvider } from '../../features/discovery/api/DiscoveryPreferences';
import { ExploreFeedProvider } from '../../features/discovery/api/ExploreFeedProvider';
import { KobbiNavigationProvider } from '../navigation/NavigationContext';
import { AuthenticationSessionProvider, useAuthenticationSession } from './AuthenticationSessionProvider';
import { CartLineStoreProvider } from './CartLineStoreProvider';
import { CatalogApiProvider } from './CatalogApiProvider';
import { WorkspaceApiProvider, type WorkspaceApis } from './WorkspaceApiProvider';
import { MissingAuthenticationServiceError } from '../../errors';
import { ReviewRemindersProvider } from '../../features/reviews';

type KobbiApplicationProvidersProperties = {
  children: ReactNode;
  catalogApi?: KobbiCatalogApi;
  authenticationService?: AuthenticationService;
  cartLineStore?: CartLineStore;
  workspaceApis?: WorkspaceApis;
  exploreFeedApi?: ExploreFeedApi;
  reviewRemindersApi?: ReviewRemindersApi;
};

function SessionCatalogApiProvider({ catalogApi, children }: { catalogApi?: KobbiCatalogApi; children: ReactNode }) {
  const { session } = useAuthenticationSession();
  const [appearanceOverrides] = useState(() => new Map<string, StoreAppearance>());
  const resolvedCatalogApi = useMemo(() => catalogApi ?? createMockCatalogApi(appearanceOverrides,
    () => session?.demoRole === 'store_owner' ? session.managedStoreSlugs : []), [catalogApi, appearanceOverrides, session]);
  return <CatalogApiProvider catalogApi={resolvedCatalogApi}>{children}</CatalogApiProvider>;
}

function SessionDiscoveryProvider({ children }: { children: ReactNode }) {
  const { session } = useAuthenticationSession();
  return <DiscoveryPreferencesProvider scope={session?.email ?? 'guest'}>{children}</DiscoveryPreferencesProvider>;
}

export function KobbiApplicationProviders({ children, catalogApi, authenticationService, cartLineStore, workspaceApis, exploreFeedApi, reviewRemindersApi }: KobbiApplicationProvidersProperties) {
  const [resolvedAuthenticationService] = useState(() => {
    if (workspaceApis?.mode === 'http' && !authenticationService) {
      throw new MissingAuthenticationServiceError();
    }
    return authenticationService ?? createMockAuthenticationService();
  });
  const [resolvedCartLineStore] = useState(() => cartLineStore ?? createCartLineStore());
  return (
    <SafeAreaProvider>
      <AuthenticationSessionProvider authenticationService={resolvedAuthenticationService}>
        <ReviewRemindersProvider api={reviewRemindersApi}>
          <SessionCatalogApiProvider catalogApi={catalogApi}>
            <CartLineStoreProvider cartLineStore={resolvedCartLineStore}>
              <WorkspaceApiProvider apis={workspaceApis}>
                <SessionDiscoveryProvider>
                  <ExploreFeedProvider api={exploreFeedApi} isHttpMode={workspaceApis?.mode === 'http' || Boolean(catalogApi)}>
                    <KobbiNavigationProvider>{children}</KobbiNavigationProvider>
                  </ExploreFeedProvider>
                </SessionDiscoveryProvider>
              </WorkspaceApiProvider>
            </CartLineStoreProvider>
          </SessionCatalogApiProvider>
        </ReviewRemindersProvider>
      </AuthenticationSessionProvider>
    </SafeAreaProvider>
  );
}
