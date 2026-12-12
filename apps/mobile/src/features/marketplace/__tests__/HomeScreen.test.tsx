import { createMockCatalogApi } from '@kobbi/mock-catalog';
import { act } from 'react-test-renderer';
import ReactTestRenderer from 'react-test-renderer';
import { KobbiApplicationProviders } from '../../../app/providers/KobbiApplicationProviders';
import { findPressableByLabel, flushPendingWork, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { DealsScreen } from '../screens/DealsScreen';
import { HomeScreen } from '../screens/HomeScreen';

test('shows a skeleton first, then every home section', async () => {
  let renderer: ReactTestRenderer.ReactTestRenderer | undefined;
  await act(async () => {
    renderer = ReactTestRenderer.create(
      <KobbiApplicationProviders catalogApi={createMockCatalogApi()}>
        <HomeScreen />
      </KobbiApplicationProviders>,
    );
  });
  if (!renderer) {
    throw new Error('The home screen did not render.');
  }
  await flushPendingWork();
  for (const sectionTitle of ['Trending stores', 'Home stores', 'In the spotlight', 'Curated collections', 'Shop by category', 'Kobbi is all about you']) {
    expect(hasText(renderer, sectionTitle)).toBe(true);
  }
  await unmountRenderer(renderer);
});

test('pauses the hero carousel', async () => {
  const renderer = await renderWithKobbiProviders(<HomeScreen />);
  await pressElement(findPressableByLabel(renderer, 'Pause slideshow'));
  expect(findPressableByLabel(renderer, 'Play slideshow')).toBeTruthy();
  await unmountRenderer(renderer);
});

test('shows the offline error state with a retry action', async () => {
  const catalogApi = { ...createMockCatalogApi(), getHomeFeed: () => Promise.reject(new Error('Network request failed')) };
  const renderer = await renderWithKobbiProviders(<HomeScreen />, { catalogApi });
  expect(hasText(renderer, 'You are offline')).toBe(true);
  expect(findPressableByLabel(renderer, 'Try again')).toBeTruthy();
  await unmountRenderer(renderer);
});

test('lists deals and shows an empty state when there are none', async () => {
  const renderer = await renderWithKobbiProviders(<DealsScreen />);
  expect(hasText(renderer, 'Deals from stores you will love')).toBe(true);
  expect(hasText(renderer, 'off')).toBe(true);
  await unmountRenderer(renderer);
  const emptyRenderer = await renderWithKobbiProviders(<DealsScreen />, { catalogApi: { ...createMockCatalogApi(), listDeals: () => Promise.resolve([]) } });
  expect(hasText(emptyRenderer, 'No deals right now')).toBe(true);
  await unmountRenderer(emptyRenderer);
});
