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
  ['Buyer dashboard', 'Your account, at a glance'],
  ['Seller dashboard', 'Store scope: adire-atelier'],
  ['Admin workspace', 'Ordinary admins cannot create administrators'],
  ['Superadmin workspace', 'Create demo administrator'],
  ['Activity history', 'Amara Bello'],
  ['Messages and support', 'ADIRE ATELIER order question'],
])('signed-out Account opens %s without introducing an administration tab', async (label, expected) => {
  const renderer = await renderWithKobbiProviders(<DemoNavigation />);
  await pressElement(findPressableByLabel(renderer, label));
  expect(hasText(renderer, expected)).toBe(true);
  expect(hasText(renderer, 'Demo data')).toBe(true);
  await unmountRenderer(renderer);
});

test('workspace entry links resolve before product-slug routes', () => {
  expect(routeFromHref('/account/dashboard')).toEqual({ name: 'BuyerDashboard' });
  expect(routeFromHref('/seller/stores/adire-atelier/dashboard')).toEqual({ name: 'SellerDashboard', storeSlug: 'adire-atelier' });
  expect(routeFromHref('/administration/superadmin')).toEqual({ name: 'Administration', role: 'superadmin' });
  expect(routeFromHref('/messages')).toEqual({ name: 'Conversations', actor: 'buyer' });
  expect(routeFromHref('/account/unknown')).toEqual({ name: 'Error', errorKind: 'notFound' });
});
