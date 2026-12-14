import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { emptyDiscoveryItems, maximumSearchInterests, minimumSearchInterestLength } from '../../../constants';
import { MissingProviderError } from '../../../errors';
import type { DiscoveryPreferences, DiscoveryState } from '../../../types';

const DiscoveryPreferencesContext = createContext<DiscoveryPreferences | null>(null);

function emptyDiscoveryState(scope: string): DiscoveryState {
  return { scope, followedStoreSlugs: [], recentSearches: [] };
}

export function DiscoveryPreferencesProvider({ children, scope }: { children: ReactNode; scope: string }) {
  const [state, setState] = useState(() => emptyDiscoveryState(scope));
  const followedStoreSlugs = state.scope === scope ? state.followedStoreSlugs : emptyDiscoveryItems;
  const recentSearches = state.scope === scope ? state.recentSearches : emptyDiscoveryItems;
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
    if (normalized.length < minimumSearchInterestLength) {
      return;
    }
    setState(current => {
      const active = current.scope === scope ? current : emptyDiscoveryState(scope);
      return { ...active, recentSearches: [normalized, ...active.recentSearches.filter(item => item !== normalized)].slice(0, maximumSearchInterests) };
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
    throw new MissingProviderError('DiscoveryPreferencesProvider');
  }
  return value;
}
