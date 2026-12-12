import { createMockCatalogApi, MockCatalogAccessError, resolveStoreThemeColors } from '@kobbi/mock-catalog';
import { findByTestIdentifier, findPressableByLabel, hasTestIdentifier, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { findMainCategorySlug } from '../api/findMainCategorySlug';
import { StoreAppearanceScreen } from '../screens/StoreAppearanceScreen';

test('recommends colour themes for the main category, previews choices, and saves them', async () => {
  const catalogApi = createMockCatalogApi();
  const renderer = await renderWithKobbiProviders(<StoreAppearanceScreen storeSlug="glow-lagos" />, { catalogApi, isSignedIn: true });
  expect(hasText(renderer, 'Recommended for Beauty')).toBe(true);
  expect(hasText(renderer, 'All themes')).toBe(true);
  expect(hasText(renderer, 'Calm lilac for self-care and gifts')).toBe(true);
  await pressElement(findByTestIdentifier(renderer, 'template-option-bold'));
  await pressElement(findPressableByLabel(renderer, 'Ocean colour theme'));
  const previewStyle = findByTestIdentifier(renderer, 'appearance-preview-bold').props.style;
  expect(previewStyle).toEqual(expect.arrayContaining([expect.objectContaining({ backgroundColor: resolveStoreThemeColors({ themeTemplate: 'bold', colorTheme: 'ocean' }).page })]));
  await pressElement(findByTestIdentifier(renderer, 'save-appearance'));
  expect(hasText(renderer, 'Saved. Buyers now see this look on your store.')).toBe(true);
  const savedStore = await catalogApi.getStore('glow-lagos');
  expect(savedStore?.appearance).toEqual({ themeTemplate: 'bold', colorTheme: 'ocean' });
  await unmountRenderer(renderer);
});

test('tells a signed-in user who does not own the store that only the owner can change it', async () => {
  const renderer = await renderWithKobbiProviders(<StoreAppearanceScreen storeSlug="eko-kicks" />, { isSignedIn: true });
  expect(hasText(renderer, 'Only the store owner can change its theme')).toBe(true);
  expect(hasTestIdentifier(renderer, 'save-appearance')).toBe(false);
  await unmountRenderer(renderer);
});

test('asks a signed-out user to sign in', async () => {
  const renderer = await renderWithKobbiProviders(<StoreAppearanceScreen storeSlug="adire-atelier" />);
  expect(hasText(renderer, 'Sign in to customize your store')).toBe(true);
  await unmountRenderer(renderer);
});

test('shows the sign in state when the API answers 401', async () => {
  const catalogApi = { ...createMockCatalogApi(), getEditableStoreAppearance: () => Promise.reject(new MockCatalogAccessError(401)) };
  const renderer = await renderWithKobbiProviders(<StoreAppearanceScreen storeSlug="adire-atelier" />, { catalogApi, isSignedIn: true });
  expect(hasText(renderer, 'Sign in to customize your store')).toBe(true);
  await unmountRenderer(renderer);
});

test('shows the owner-only message when saving is rejected with 403', async () => {
  const mockCatalogApi = createMockCatalogApi();
  const catalogApi = { ...mockCatalogApi, updateStoreAppearance: () => Promise.reject(new MockCatalogAccessError(403)) };
  const renderer = await renderWithKobbiProviders(<StoreAppearanceScreen storeSlug="adire-atelier" />, { catalogApi, isSignedIn: true });
  await pressElement(findByTestIdentifier(renderer, 'save-appearance'));
  expect(hasText(renderer, 'Only the store owner can change its theme.')).toBe(true);
  await unmountRenderer(renderer);
});

test('finds the most common product category', () => {
  const products = [{ categorySlug: 'beauty' }, { categorySlug: 'women' }, { categorySlug: 'beauty' }].map(product => product as Parameters<typeof findMainCategorySlug>[0][number]);
  expect(findMainCategorySlug(products)).toBe('beauty');
  expect(findMainCategorySlug([])).toBeNull();
});
