import { createMockCatalogApi } from '@kobbi/mock-catalog';
import { findPressableByLabel, hasTestIdentifier, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { StoreScreen } from '../screens/StoreScreen';

test('renders the store in its saved template with products', async () => {
  const catalogApi = createMockCatalogApi();
  const store = await catalogApi.getStore('adire-atelier');
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="adire-atelier" />, { catalogApi });
  expect(hasTestIdentifier(renderer, `store-screen-${store?.appearance.themeTemplate}`)).toBe(true);
  expect(hasText(renderer, 'On sale')).toBe(true);
  await unmountRenderer(renderer);
});

test.each([
  ['classic', 'store-banner-centered'],
  ['editorial', 'store-banner-split'],
  ['bold', 'store-banner-fullBleed'],
  ['minimal', 'store-banner-plain'],
  ['playful', 'store-banner-stacked'],
] as const)('renders the %s template with its own banner', async (themeTemplate, bannerTestIdentifier) => {
  const catalogApi = createMockCatalogApi();
  await catalogApi.updateStoreAppearance('glow-lagos', { themeTemplate, accentColor: '#c2547a' });
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="glow-lagos" />, { catalogApi });
  expect(hasTestIdentifier(renderer, `store-screen-${themeTemplate}`)).toBe(true);
  expect(hasTestIdentifier(renderer, bannerTestIdentifier)).toBe(true);
  await unmountRenderer(renderer);
});

test('shows an empty state for a store without products', async () => {
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="lagos-leather-co" />);
  expect(hasText(renderer, 'No products yet')).toBe(true);
  await unmountRenderer(renderer);
});

test('shows an empty state when filters match nothing and clears them', async () => {
  const mockCatalogApi = createMockCatalogApi();
  const catalogApi = {
    ...mockCatalogApi,
    listStoreProducts: (storeSlug: string, query: Parameters<typeof mockCatalogApi.listStoreProducts>[1]) => (query.isOnSaleOnly ? Promise.resolve([]) : mockCatalogApi.listStoreProducts(storeSlug, query)),
  };
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="adire-atelier" />, { catalogApi });
  await pressElement(findPressableByLabel(renderer, 'On sale'));
  expect(hasText(renderer, 'No matching products')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Clear filters'));
  expect(hasText(renderer, 'No matching products')).toBe(false);
  await unmountRenderer(renderer);
});

test('shows not found for an unknown store', async () => {
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="missing-store" />);
  expect(hasText(renderer, 'We could not find that')).toBe(true);
  await unmountRenderer(renderer);
});
