import { createMockCatalogApi, resolveStoreThemeColors } from '@kobbi/mock-catalog';
import { findByTestIdentifier, findPressableByLabel, hasTestIdentifier, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { StoreScreen } from '../screens/StoreScreen';
import { Text } from 'react-native';
import { useNavigationState } from '../../../app/navigation/NavigationContext';
import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';

function NavigationProbe() {
  const { activeTab, stacks } = useNavigationState();
  return <Text>{JSON.stringify(stacks[activeTab].at(-1))}</Text>;
}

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
  await catalogApi.updateStoreAppearance('glow-lagos', { themeTemplate, colorTheme: 'blush' });
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="glow-lagos" />, { catalogApi });
  expect(hasTestIdentifier(renderer, `store-screen-${themeTemplate}`)).toBe(true);
  expect(hasTestIdentifier(renderer, bannerTestIdentifier)).toBe(true);
  const expectedColors = resolveStoreThemeColors({ themeTemplate, colorTheme: 'blush' });
  const screenStyle = findByTestIdentifier(renderer, `store-screen-${themeTemplate}`).props.style;
  expect(screenStyle).toEqual(expect.arrayContaining([expect.objectContaining({ backgroundColor: expectedColors.page })]));
  await unmountRenderer(renderer);
});

test('a signed-in buyer cannot customize even a store owned by the seller fixture', async () => {
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug="adire-atelier" />, { signedInAs: 'buyer' });
  expect(hasTestIdentifier(renderer, 'customize-store')).toBe(false);
  expect(hasTestIdentifier(renderer, 'message-store')).toBe(true);
  await unmountRenderer(renderer);
});

test('a buyer starts a new store conversation and is routed to that exact thread', async () => {
  const workspaceApis = createDemoWorkspaceApis();
  const renderer = await renderWithKobbiProviders(<><StoreScreen storeSlug="glow-lagos" /><NavigationProbe /></>, { signedInAs: 'buyer', workspaceApis });
  await pressElement(findByTestIdentifier(renderer, 'message-store'));
  const conversation = (await workspaceApis.communicationApis.buyer.listConversations()).find(item => item.storeSlug === 'glow-lagos');
  expect(conversation).toBeDefined();
  expect(hasText(renderer, `"conversationId":"${conversation?.id}"`)).toBe(true);
  expect(hasText(renderer, '"name":"Conversation"')).toBe(true);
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

test.each([
  ['the owner is signed in', 'adire-atelier', true, true],
  ['the buyer is signed out', 'adire-atelier', false, false],
  ['the signed-in user does not own the store', 'eko-kicks', true, false],
] as const)('shows Customize only when %s', async (_scenario, storeSlug, isSignedIn, isCustomizeShown) => {
  const renderer = await renderWithKobbiProviders(<StoreScreen storeSlug={storeSlug} />, { isSignedIn });
  expect(hasTestIdentifier(renderer, 'customize-store')).toBe(isCustomizeShown);
  await unmountRenderer(renderer);
});
