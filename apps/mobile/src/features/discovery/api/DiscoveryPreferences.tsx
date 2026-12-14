import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

type DiscoveryPreferences = {
  followedStoreSlugs: string[];
  recentSearches: string[];
  toggleFollow: (storeSlug: string) => void;
  recordSearch: (search: string) => void;
  clearSearches: () => void;
};

const DiscoveryPreferencesContext = createContext<DiscoveryPreferences | null>(null);

type DiscoveryState = { scope: string; followedStoreSlugs: string[]; recentSearches: string[] };
const emptyItems: string[] = [];

function emptyDiscoveryState(scope: string): DiscoveryState {
  return { scope, followedStoreSlugs: [], recentSearches: [] };
}

export function DiscoveryPreferencesProvider({ children, scope }: { children: ReactNode; scope: string }) {
  const [state, setState] = useState(() => emptyDiscoveryState(scope));
  const followedStoreSlugs = state.scope === scope ? state.followedStoreSlugs : emptyItems;
  const recentSearches = state.scope === scope ? state.recentSearches : emptyItems;
  useEffect(() => {
    setState(current => current.scope === scope ? current : emptyDiscoveryState(scope));
  }, [scope]);
  const toggleFollow = useCallback((slug: string) => setState(current => {
    const active = current.scope === scope ? current : emptyDiscoveryState(scope);
    const followed = active.followedStoreSlugs;
    return { ...active, followedStoreSlugs: followed.includes(slug) ? followed.filter(item => item !== slug) : [...followed, slug] };
  }), [scope]);
  const recordSearch = useCallback((search: string) => {
    const normalized = search.trim().toLowerCase();
    if (normalized.length < 2) {
      return;
    }
    setState(current => {
      const active = current.scope === scope ? current : emptyDiscoveryState(scope);
      return { ...active, recentSearches: [normalized, ...active.recentSearches.filter(item => item !== normalized)].slice(0, 10) };
    });
  }, [scope]);
  const clearSearches = useCallback(() => setState(current => ({
    ...(current.scope === scope ? current : emptyDiscoveryState(scope)), recentSearches: [],
  })), [scope]);
  const value = useMemo(() => ({ followedStoreSlugs, recentSearches, toggleFollow, recordSearch, clearSearches }),
    [followedStoreSlugs, recentSearches, toggleFollow, recordSearch, clearSearches]);
  return <DiscoveryPreferencesContext.Provider value={value}>{children}</DiscoveryPreferencesContext.Provider>;
}

export function useDiscoveryPreferences(): DiscoveryPreferences {
  const value = useContext(DiscoveryPreferencesContext);
  if (!value) {
    throw new Error('Discovery preferences require DiscoveryPreferencesProvider.');
  }
  return value;
}
