import type { ExploreFeedApi } from '@kobbi/api-contracts';
import { createMockExploreFeedApi } from '@kobbi/mock-catalog';
import { createContext, useContext, useMemo, type ReactNode } from 'react';

const ExploreFeedContext = createContext<ExploreFeedApi | null>(null);

export function ExploreFeedProvider({ api, isHttpMode, children }: { api?: ExploreFeedApi; isHttpMode: boolean; children: ReactNode }) {
  const resolvedApi = useMemo(() => {
    if (api) {
      return api;
    }
    if (isHttpMode) {
      return null;
    }
    return createMockExploreFeedApi();
  }, [api, isHttpMode]);
  return <ExploreFeedContext.Provider value={resolvedApi}>{children}</ExploreFeedContext.Provider>;
}

export function useExploreFeedApi(): ExploreFeedApi | null {
  return useContext(ExploreFeedContext);
}
