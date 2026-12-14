import { createMockExploreFeedApi, listAllMockProducts } from '@kobbi/mock-catalog';
import { useState } from 'react';
import { Text } from 'react-native';
import { act } from 'react-test-renderer';
import { DiscoveryPreferencesProvider, useDiscoveryPreferences } from '../api/DiscoveryPreferences';
import { SearchScreen } from '../screens/SearchScreen';
import { StoreScreen } from '../../stores/screens/StoreScreen';
import { findByTestIdentifier, findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';

test('mock feed returns every product without duplication across pages', async () => {
  const api = createMockExploreFeedApi();
  const ids: string[] = [];
  let cursor: string | null = null;
  do {
    const page = await api.getExploreFeed({ cursor, followedStoreSlugs: [], recentSearches: [] });
    ids.push(...page.products.map(product => product.id));
    cursor = page.nextCursor;
  } while (cursor !== null);
  expect(new Set(ids).size).toBe(listAllMockProducts().length);
  expect(ids.length).toBe(listAllMockProducts().length);
});

test('following a store ranks its products before other products and searches influence the feed', async () => {
  const api = createMockExploreFeedApi();
  const followed = await api.getExploreFeed({ cursor: null, followedStoreSlugs: ['glow-lagos'], recentSearches: [] });
  expect(followed.products[0].storeSlug).toBe('glow-lagos');
  const search = await api.getExploreFeed({ cursor: null, followedStoreSlugs: [], recentSearches: ['adire'] });
  expect(`${search.products[0].title} ${search.products[0].storeName}`.toLowerCase()).toContain('adire');
  await expect(api.getExploreFeed({ cursor: 'not-a-cursor', followedStoreSlugs: [], recentSearches: [] })).rejects.toThrow();
});

function FollowedStoreStatus() {
  const { followedStoreSlugs } = useDiscoveryPreferences();
  return <Text>{followedStoreSlugs.join(',')}</Text>;
}

function SearchInterestStatus() {
  const { recentSearches, clearSearches } = useDiscoveryPreferences();
  return <Text testID="search-interest-status" accessibilityRole="button" onPress={clearSearches}>{recentSearches.join(',')}</Text>;
}

test('only an explicitly submitted search changes interests and interests can be cleared', async () => {
  const renderer = await renderWithKobbiProviders(<><SearchScreen /><SearchInterestStatus /></>);
  const input = findByTestIdentifier(renderer, 'search-input');
  await act(async () => input.props.onChangeText('linen'));
  expect(findByTestIdentifier(renderer, 'search-interest-status').props.children).toBe('');
  await act(async () => input.props.onSubmitEditing());
  expect(findByTestIdentifier(renderer, 'search-interest-status').props.children).toBe('linen');
  await act(async () => findByTestIdentifier(renderer, 'search-interest-status').props.onPress());
  expect(findByTestIdentifier(renderer, 'search-interest-status').props.children).toBe('');
  await unmountRenderer(renderer);
});

test('store follow button updates the shared discovery preferences and can be undone', async () => {
  const renderer = await renderWithKobbiProviders(<><StoreScreen storeSlug="adire-atelier" /><FollowedStoreStatus /></>);
  await pressElement(findPressableByLabel(renderer, 'Follow ADIRE ATELIER'));
  expect(hasText(renderer, 'adire-atelier')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Unfollow ADIRE ATELIER'));
  expect(hasText(renderer, 'adire-atelier')).toBe(false);
  await unmountRenderer(renderer);
});

function ScopeTestControls() {
  const [scope, setScope] = useState('first');
  return <DiscoveryPreferencesProvider scope={scope}><ScopeTestConsumer changeScope={() => setScope('second')} /></DiscoveryPreferencesProvider>;
}

function ScopeTestConsumer({ changeScope }: { changeScope: () => void }) {
  const { followedStoreSlugs, toggleFollow } = useDiscoveryPreferences();
  const [retainedValue, setRetainedValue] = useState('before');
  return <>
    <Text testID="followed-scopes">{followedStoreSlugs.join(',')}</Text>
    <Text testID="retained-value">{retainedValue}</Text>
    <Text accessibilityLabel="Follow test store" onPress={() => { toggleFollow('test-store'); setRetainedValue('after'); }}>Follow</Text>
    <Text accessibilityLabel="Switch account" onPress={changeScope}>Switch</Text>
  </>;
}

test('switching accounts clears discovery signals without resetting navigation children', async () => {
  const renderer = await renderWithKobbiProviders(<ScopeTestControls />);
  await pressElement(findPressableByLabel(renderer, 'Follow test store'));
  expect(findByTestIdentifier(renderer, 'followed-scopes').props.children).toBe('test-store');
  await pressElement(findPressableByLabel(renderer, 'Switch account'));
  expect(findByTestIdentifier(renderer, 'followed-scopes').props.children).toBe('');
  expect(findByTestIdentifier(renderer, 'retained-value').props.children).toBe('after');
  await unmountRenderer(renderer);
});
