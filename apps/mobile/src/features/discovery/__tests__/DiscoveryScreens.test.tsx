import { act } from 'react-test-renderer';
import { findByTestIdentifier, flushPendingWork, hasText, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { CategoryScreen } from '../screens/CategoryScreen';
import { ExploreScreen } from '../screens/ExploreScreen';
import { SearchScreen } from '../screens/SearchScreen';

test('lists marketplace categories', async () => {
  const renderer = await renderWithKobbiProviders(<ExploreScreen />);
  expect(hasText(renderer, 'Beauty')).toBe(true);
  expect(hasText(renderer, 'Pet supplies')).toBe(true);
  await unmountRenderer(renderer);
});

test('renders a category page with shelves', async () => {
  const renderer = await renderWithKobbiProviders(<CategoryScreen categorySlug="beauty" />);
  expect(hasText(renderer, 'Top rated')).toBe(true);
  expect(hasText(renderer, 'New this week')).toBe(true);
  expect(hasText(renderer, 'Bestsellers')).toBe(true);
  await unmountRenderer(renderer);
});

test('shows not found for an unknown category', async () => {
  const renderer = await renderWithKobbiProviders(<CategoryScreen categorySlug="does-not-exist" />);
  expect(hasText(renderer, 'We could not find that')).toBe(true);
  await unmountRenderer(renderer);
});

test('shows suggestions and an empty state when nothing matches', async () => {
  const renderer = await renderWithKobbiProviders(<SearchScreen />);
  await flushPendingWork(300);
  expect(hasText(renderer, 'Popular right now')).toBe(true);
  await act(async () => {
    findByTestIdentifier(renderer, 'search-input').props.onChangeText('zzzqqqxxx');
  });
  await flushPendingWork(300);
  expect(hasText(renderer, 'No matches')).toBe(true);
  await unmountRenderer(renderer);
});
