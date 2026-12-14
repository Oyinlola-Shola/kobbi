import { hasText, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { AccountScreen } from '../screens/AccountScreen';
import { OrdersScreen } from '../screens/OrdersScreen';
import { SavedItemsScreen } from '../screens/SavedItemsScreen';

test('shows the signed-out account with sign in and create account actions', async () => {
  const renderer = await renderWithKobbiProviders(<AccountScreen />);
  expect(hasText(renderer, 'Sign in to track orders and check out')).toBe(true);
  expect(hasText(renderer, 'Create account')).toBe(true);
  expect(hasText(renderer, 'Store appearance')).toBe(false);
  await unmountRenderer(renderer);
});

test('asks signed-out users to sign in for orders and shows empty saved items', async () => {
  const ordersRenderer = await renderWithKobbiProviders(<OrdersScreen />);
  expect(hasText(ordersRenderer, 'Sign in to see the order workspace')).toBe(true);
  await unmountRenderer(ordersRenderer);
  const savedRenderer = await renderWithKobbiProviders(<SavedItemsScreen />);
  expect(hasText(savedRenderer, 'Nothing saved yet')).toBe(true);
  await unmountRenderer(savedRenderer);
});
