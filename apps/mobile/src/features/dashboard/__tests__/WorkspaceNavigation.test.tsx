import { useEffect } from 'react';
import { useKobbiNavigation, useNavigationState } from '../../../app/navigation/NavigationContext';
import { RouteScreen } from '../../../app/navigation/RouteScreen';
import { routeFromHref } from '../../../app/routes/routeFromHref';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';

function DemoNavigation() {
  const navigation = useKobbiNavigation();
  const state = useNavigationState();
  useEffect(() => navigation.switchTab('account'), [navigation]);
  const stack = state.stacks[state.activeTab];
  return <RouteScreen route={stack[stack.length - 1].route} />;
}

test.each([
  ['Buyer dashboard', 'Your account, at a glance', 'buyer'],
  ['Seller dashboard: adire-atelier', 'Store scope: adire-atelier', 'store_owner'],
  ['Admin workspace', 'Ordinary admins cannot create administrators', 'admin'],
  ['Superadmin workspace', 'Create demo administrator', 'superadmin'],
  ['Activity history', 'Amara Bello', 'buyer'],
  ['Messages and support', 'ADIRE ATELIER order question', 'buyer'],
] as const)('eligible Account opens %s without introducing an administration tab', async (label, expected, signedInAs) => {
  const renderer = await renderWithKobbiProviders(<DemoNavigation />, { signedInAs });
  await pressElement(findPressableByLabel(renderer, label));
  expect(hasText(renderer, expected)).toBe(true);
  expect(hasText(renderer, 'Demo data')).toBe(true);
  await unmountRenderer(renderer);
});

test('signed-out Account does not expose private workspaces', async () => {
  const renderer = await renderWithKobbiProviders(<DemoNavigation />);
  expect(hasText(renderer, 'Buyer dashboard')).toBe(false);
  expect(hasText(renderer, 'Seller dashboard')).toBe(false);
  expect(hasText(renderer, 'Admin workspace')).toBe(false);
  expect(hasText(renderer, 'Superadmin workspace')).toBe(false);
  expect(hasText(renderer, 'Sign in')).toBe(true);
  await unmountRenderer(renderer);
});

test('workspace entry links resolve before product-slug routes', () => {
  expect(routeFromHref('/account/dashboard')).toEqual({ name: 'BuyerDashboard' });
  expect(routeFromHref('/seller/stores/adire-atelier/dashboard')).toEqual({ name: 'SellerDashboard', storeSlug: 'adire-atelier' });
  expect(routeFromHref('/administration/superadmin')).toEqual({ name: 'Administration', role: 'superadmin' });
  expect(routeFromHref('/messages')).toEqual({ name: 'Conversations', actor: 'buyer' });
  expect(routeFromHref('/account/unknown')).toEqual({ name: 'Error', errorKind: 'notFound' });
});
