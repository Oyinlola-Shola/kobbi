import type { ProductSummary } from '@kobbi/api-contracts';

export type DiscoveryPreferences = {
  followedStoreSlugs: string[];
  recentSearches: string[];
  toggleFollow: (storeSlug: string) => void;
  recordSearch: (search: string) => void;
  clearSearches: () => void;
};

export type DiscoveryState = { scope: string; followedStoreSlugs: string[]; recentSearches: string[] };

export type FeedState = {
  products: ProductSummary[];
  nextCursor: string | null;
  status: 'loading' | 'ready' | 'loadingMore' | 'error' | 'unavailable';
};
