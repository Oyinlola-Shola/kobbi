import { listMockProductsForStore } from '@kobbi/mock-catalog';
import { createCartLineStore } from '../../carts/api/cartLineStore';
import { findByTestIdentifier, findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { ProductScreen } from '../screens/ProductScreen';

const inStockProduct = listMockProductsForStore('adire-atelier').find(product => product.isInStock);

test('adds the chosen quantity to the cart and confirms it', async () => {
  if (!inStockProduct) {
    throw new Error('The mock catalog has no in-stock product for this store.');
  }
  const cartLineStore = createCartLineStore();
  const renderer = await renderWithKobbiProviders(<ProductScreen storeSlug="adire-atelier" productSlug={inStockProduct.slug} />, { cartLineStore });
  expect(hasText(renderer, inStockProduct.title)).toBe(true);
  await pressElement(findPressableByLabel(renderer, `Increase quantity of ${inStockProduct.title}`));
  await pressElement(findByTestIdentifier(renderer, 'add-to-cart'));
  expect(hasText(renderer, 'Added to cart')).toBe(true);
  expect(cartLineStore.readCartLines()).toEqual([{ productIdentifier: inStockProduct.id, quantity: 2 }]);
  await unmountRenderer(renderer);
});

test('opens collapsible sections and shows reviews', async () => {
  if (!inStockProduct) {
    throw new Error('The mock catalog has no in-stock product for this store.');
  }
  const renderer = await renderWithKobbiProviders(<ProductScreen storeSlug="adire-atelier" productSlug={inStockProduct.slug} />);
  expect(hasText(renderer, 'Highlights')).toBe(true);
  expect(hasText(renderer, 'You might also like')).toBe(true);
  const reviewsHeader = renderer.root.findAll(node => typeof node.props.accessibilityLabel === 'string' && node.props.accessibilityLabel.startsWith('Reviews') && typeof node.props.onPress === 'function')[0];
  await pressElement(reviewsHeader);
  expect(hasText(renderer, 'reviews')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Delivery & Returns'));
  expect(hasText(renderer, 'escrow')).toBe(true);
  await unmountRenderer(renderer);
});

test('shows not found for an unknown product', async () => {
  const renderer = await renderWithKobbiProviders(<ProductScreen storeSlug="adire-atelier" productSlug="missing-product" />);
  expect(hasText(renderer, 'We could not find that')).toBe(true);
  await unmountRenderer(renderer);
});
