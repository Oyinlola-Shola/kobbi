import type { KobbiCatalogApi } from '@kobbi/api-contracts';
import { createContext, useContext, type ReactNode } from 'react';

const CatalogApiContext = createContext<KobbiCatalogApi | null>(null);

export function CatalogApiProvider({ catalogApi, children }: { catalogApi: KobbiCatalogApi; children: ReactNode }) {
  return <CatalogApiContext.Provider value={catalogApi}>{children}</CatalogApiContext.Provider>;
}

export function useCatalogApi(): KobbiCatalogApi {
  const catalogApi = useContext(CatalogApiContext);
  if (!catalogApi) {
    throw new Error('useCatalogApi must be used inside CatalogApiProvider.');
  }
  return catalogApi;
}
