import type { ProductSummary } from '@kobbi/api-contracts';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useDiscoveryPreferences } from '../api/DiscoveryPreferences';
import { useExploreFeedApi } from '../api/ExploreFeedProvider';

type FeedState = {
  products: ProductSummary[];
  nextCursor: string | null;
  status: 'loading' | 'ready' | 'loadingMore' | 'error' | 'unavailable';
};

export function useExploreFeed() {
  const api = useExploreFeedApi();
  const { followedStoreSlugs, recentSearches } = useDiscoveryPreferences();
  const [revision, setRevision] = useState(0);
  const [state, setState] = useState<FeedState>({ products: [], nextCursor: null, status: 'loading' });
  const generation = useRef(0);
  const loadingMore = useRef(false);

  useEffect(() => {
    const currentGeneration = ++generation.current;
    loadingMore.current = false;
    if (!api) {
      setState({ products: [], nextCursor: null, status: 'unavailable' });
      return;
    }
    setState({ products: [], nextCursor: null, status: 'loading' });
    api.getExploreFeed({ cursor: null, followedStoreSlugs, recentSearches }).then(page => {
      if (generation.current === currentGeneration) {
        setState({ products: page.products, nextCursor: page.nextCursor, status: 'ready' });
      }
    }, () => {
      if (generation.current === currentGeneration) {
        setState({ products: [], nextCursor: null, status: 'error' });
      }
    });
    return () => { generation.current += 1; };
  }, [api, followedStoreSlugs, recentSearches, revision]);

  const loadMore = useCallback(() => {
    if (!api || !state.nextCursor || state.status !== 'ready' || loadingMore.current) {
      return;
    }
    loadingMore.current = true;
    const currentGeneration = generation.current;
    setState(current => ({ ...current, status: 'loadingMore' }));
    api.getExploreFeed({ cursor: state.nextCursor, followedStoreSlugs, recentSearches }).then(page => {
      if (generation.current === currentGeneration) {
        loadingMore.current = false;
        setState(current => ({ products: [...current.products, ...page.products], nextCursor: page.nextCursor, status: 'ready' }));
      }
    }, () => {
      if (generation.current === currentGeneration) {
        loadingMore.current = false;
        setState(current => ({ ...current, status: 'error' }));
      }
    });
  }, [api, followedStoreSlugs, recentSearches, state.nextCursor, state.status]);

  return { ...state, loadMore, retry: () => setRevision(current => current + 1) };
}
