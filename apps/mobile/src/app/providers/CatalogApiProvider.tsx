import type { KobbiCatalogApi } from '@kobbi/api-contracts';
import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';
import { MissingProviderError } from '../../errors';

type CatalogApiContextValue = { catalogApi: KobbiCatalogApi; catalogRevision: number; markCatalogChanged: () => void };

const CatalogApiContext = createContext<CatalogApiContextValue | null>(null);

export function CatalogApiProvider({ catalogApi, children }: { catalogApi: KobbiCatalogApi; children: ReactNode }) {
  const [catalogRevision, setCatalogRevision] = useState(0);
  const markCatalogChanged = useCallback(() => setCatalogRevision(currentRevision => currentRevision + 1), []);
  const value = useMemo(() => ({ catalogApi, catalogRevision, markCatalogChanged }), [catalogApi, catalogRevision, markCatalogChanged]);
  return <CatalogApiContext.Provider value={value}>{children}</CatalogApiContext.Provider>;
}

function useCatalogApiContext(): CatalogApiContextValue {
  const value = useContext(CatalogApiContext);
  if (!value) {
    throw new MissingProviderError('CatalogApiProvider');
  }
  return value;
}

export function useCatalogApi(): KobbiCatalogApi {
  return useCatalogApiContext().catalogApi;
}

export function useCatalogRevision(): { catalogRevision: number; markCatalogChanged: () => void } {
  const { catalogRevision, markCatalogChanged } = useCatalogApiContext();
  return { catalogRevision, markCatalogChanged };
}
