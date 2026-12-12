import { createMockCatalogApi } from '@kobbi/mock-catalog';
import { findByTestIdentifier, findPressableByLabel, hasTestIdentifier, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { StoreAppearanceScreen } from '../screens/StoreAppearanceScreen';

test('previews a template and accent, then saves them to the store', async () => {
  const catalogApi = createMockCatalogApi();
  const renderer = await renderWithKobbiProviders(<StoreAppearanceScreen storeSlug="adire-atelier" />, { catalogApi });
  expect(hasText(renderer, 'Live preview')).toBe(true);
  await pressElement(findByTestIdentifier(renderer, 'template-option-playful'));
  expect(hasTestIdentifier(renderer, 'appearance-preview-playful')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Accent colour #7a3fa0'));
  await pressElement(findByTestIdentifier(renderer, 'save-appearance'));
  expect(hasText(renderer, 'Saved. Buyers now see this look on your store.')).toBe(true);
  const savedStore = await catalogApi.getStore('adire-atelier');
  expect(savedStore?.appearance).toEqual({ themeTemplate: 'playful', accentColor: '#7a3fa0' });
  await unmountRenderer(renderer);
});
