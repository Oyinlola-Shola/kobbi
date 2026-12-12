import { listMockProductsForStore } from '@kobbi/mock-catalog';
import { KobbiApplication } from '../../../app/KobbiApplication';
import { createMockAuthenticationService } from '../../authentication/api/mockAuthenticationService';
import { createCartLineStore } from '../api/cartLineStore';
import { CartScreen } from '../screens/CartScreen';
import { findByTestIdentifier, findPressableByLabel, hasTestIdentifier, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';

const [firstProduct, secondProduct] = listMockProductsForStore('adire-atelier');
const otherStoreProduct = listMockProductsForStore('glow-lagos')[0];

test('shows the empty cart state', async () => {
  const renderer = await renderWithKobbiProviders(<CartScreen />);
  expect(hasText(renderer, 'Your cart is empty')).toBe(true);
  await unmountRenderer(renderer);
});

test('groups lines by store and updates quantities and removals', async () => {
  const cartLineStore = createCartLineStore([
    { productIdentifier: firstProduct.id, quantity: 1 },
    { productIdentifier: secondProduct.id, quantity: 1 },
    { productIdentifier: otherStoreProduct.id, quantity: 1 },
  ]);
  const renderer = await renderWithKobbiProviders(<CartScreen />, { cartLineStore });
  expect(hasTestIdentifier(renderer, 'store-cart-adire-atelier')).toBe(true);
  expect(hasTestIdentifier(renderer, 'store-cart-glow-lagos')).toBe(true);
  expect(hasText(renderer, 'Subtotal (2 items)')).toBe(true);
  await pressElement(findPressableByLabel(renderer, `Increase quantity of ${firstProduct.title}`));
  expect(hasText(renderer, 'Subtotal (3 items)')).toBe(true);
  await pressElement(findPressableByLabel(renderer, `Remove ${otherStoreProduct.title}`));
  expect(hasTestIdentifier(renderer, 'store-cart-glow-lagos')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Remove ADIRE ATELIER cart'));
  expect(hasText(renderer, 'Your cart is empty')).toBe(true);
  await unmountRenderer(renderer);
});

test('sends a signed-out buyer to sign in from checkout', async () => {
  const cartLineStore = createCartLineStore([{ productIdentifier: firstProduct.id, quantity: 1 }]);
  const renderer = await renderWithKobbiProviders(<KobbiApplication hasSeenOnboarding authenticationService={createMockAuthenticationService(0)} cartLineStore={cartLineStore} />);
  await pressElement(findByTestIdentifier(renderer, 'tab-cart'));
  expect(hasTestIdentifier(renderer, 'cart-screen')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Continue to checkout with ADIRE ATELIER'));
  expect(hasText(renderer, 'Sign in to Kobbi')).toBe(true);
  await unmountRenderer(renderer);
});
