import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { useNavigationState } from '../../../app/navigation/NavigationContext';
import { Text } from 'react-native';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { OrdersScreen } from '../../account/screens/OrdersScreen';
import { OrderPreviewScreen } from '../screens/OrderPreviewScreen';

test('buyer orders expose labelled sample previews', async () => {
  function CurrentRoute() {
    const state = useNavigationState();
    return <Text>{JSON.stringify(state.stacks[state.activeTab].at(-1)?.route)}</Text>;
  }
  const renderer = await renderWithKobbiProviders(<><OrdersScreen /><CurrentRoute /></>, { isSignedIn: true });
  expect(hasText(renderer, 'Sample orders, not your purchase history')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'View preview for KB-2048'));
  expect(hasText(renderer, '"name":"OrderPreview","role":"buyer","orderId":"buyer-order-1"')).toBe(true);
  await unmountRenderer(renderer);
});

test('a managed store can view its scoped order preview', async () => {
  const renderer = await renderWithKobbiProviders(
    <OrderPreviewScreen route={{ name: 'OrderPreview', role: 'store', storeSlug: 'adire-atelier', orderId: 'store-order-1' }} />,
    { signedInAs: 'store_owner' },
  );
  expect(hasText(renderer, 'SO-7312')).toBe(true);
  expect(hasText(renderer, 'adire-atelier')).toBe(true);
  await unmountRenderer(renderer);
});

test('buyer preview shows only known fixture fields and does not invent actions', async () => {
  const renderer = await renderWithKobbiProviders(
    <OrderPreviewScreen route={{ name: 'OrderPreview', role: 'buyer', orderId: 'buyer-order-1' }} />,
    { isSignedIn: true },
  );
  expect(hasText(renderer, 'KB-2048')).toBe(true);
  expect(hasText(renderer, 'Demo order · read only')).toBe(true);
  expect(hasText(renderer, 'receipt or review eligibility are not available')).toBe(true);
  expect(renderer.root.findAll(node => node.props.accessibilityLabel === 'Confirm delivery')).toHaveLength(0);
  await unmountRenderer(renderer);
});

test('unknown, other-role, unauthorized store and signed-out previews are unavailable', async () => {
  const routes = [
    { name: 'OrderPreview', role: 'buyer', orderId: 'missing' },
    { name: 'OrderPreview', role: 'buyer', orderId: 'store-order-1' },
    { name: 'OrderPreview', role: 'store', storeSlug: 'other-store', orderId: 'store-order-1' },
  ] as const;
  for (const route of routes) {
    const renderer = await renderWithKobbiProviders(<OrderPreviewScreen route={route} />, { isSignedIn: true });
    expect(hasText(renderer, 'unavailable')).toBe(true);
    await unmountRenderer(renderer);
  }
  const renderer = await renderWithKobbiProviders(<OrderPreviewScreen route={routes[1]} />);
  expect(hasText(renderer, 'unavailable')).toBe(true);
  await unmountRenderer(renderer);
});

test('HTTP workspaces never display demo order details', async () => {
  const apis = { ...createDemoWorkspaceApis(), mode: 'http' as const };
  const readDashboard = jest.spyOn(apis.dashboardApi, 'readDashboard');
  const renderer = await renderWithKobbiProviders(
    <OrderPreviewScreen route={{ name: 'OrderPreview', role: 'buyer', orderId: 'buyer-order-1' }} />,
    { isSignedIn: true, workspaceApis: apis },
  );
  expect(hasText(renderer, 'unavailable')).toBe(true);
  expect(readDashboard).not.toHaveBeenCalled();
  await unmountRenderer(renderer);
});
