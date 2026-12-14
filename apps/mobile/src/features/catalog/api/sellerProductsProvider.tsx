import type { SellerProductsApi } from '@kobbi/api-contracts';
import { createMockSellerProductsApi } from '@kobbi/mock-catalog';
import { createContext, useContext, useMemo, type ReactNode } from 'react';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { MissingProviderError } from '../../../errors';
import { SellerProductsUnavailableError } from '../errors';

const SellerProductsContext = createContext<SellerProductsApi | null>(null);

function unavailable(): never {
  throw new SellerProductsUnavailableError();
}

export function SellerProductsProvider({ mode, children }: { mode: 'demo' | 'http'; children: ReactNode }) {
  const { session } = useAuthenticationSession();
  const api = useMemo<SellerProductsApi>(() => mode === 'demo'
    ? createMockSellerProductsApi(() => session?.demoRole === 'store_owner' ? session.managedStoreSlugs : [])
    : { listDrafts: async () => unavailable(), createDraft: async () => unavailable(), updateDraft: async () => unavailable() },
  [mode, session]);
  return <SellerProductsContext.Provider value={api}>{children}</SellerProductsContext.Provider>;
}

export function useSellerProductsApi(): SellerProductsApi {
  const api = useContext(SellerProductsContext);
  if (!api) {
    throw new MissingProviderError('SellerProductsProvider');
  }
  return api;
}
