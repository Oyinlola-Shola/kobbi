import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { useNavigationState } from '../../../app/navigation/NavigationContext';
import { Text } from 'react-native';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { OrdersScreen } from '../../account/screens/OrdersScreen';
import { OrderPreviewScreen } from '../screens/OrderPreviewScreen';
import { createMockDashboardApi, findMockProductInStore } from '@kobbi/mock-catalog';
import { isDashboard } from '../../dashboard/api/workspaceResponseValidation';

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

test('preview order product links open the exact ordered catalog product', async () => {
  function CurrentRoute() {
    const state = useNavigationState();
    return <Text>{JSON.stringify(state.stacks[state.activeTab].at(-1)?.route)}</Text>;
  }
  const renderer = await renderWithKobbiProviders(<>
    <OrderPreviewScreen route={{ name: 'OrderPreview', role: 'buyer', orderId: 'buyer-order-1' }} />
    <CurrentRoute />
  </>, { isSignedIn: true });
  await pressElement(findPressableByLabel(renderer, 'View product: Blue Frock'));
  expect(hasText(renderer, '"name":"Product","storeSlug":"adire-atelier","productSlug":"blue-frock"')).toBe(true);
  await unmountRenderer(renderer);
});

test('all preview order items resolve to matching products with consistent totals and store scope', async () => {
  const api = createMockDashboardApi();
  const buyer = await api.readDashboard({ role: 'buyer', section: 'orders' });
  const store = await api.readDashboard({ role: 'store', storeSlug: 'adire-atelier', section: 'orders' });
  expect(store.metrics.find(metric => metric.label === 'Funds held')?.value).toEqual({
    kind: 'money', amount: store.entries.find(entry => entry.status === 'in_transit')?.amount,
  });
  for (const dashboard of [buyer, store]) {
    for (const entry of dashboard.entries) {
      expect(entry.orderItems?.length).toBeGreaterThan(0);
      let total = 0;
      for (const item of entry.orderItems ?? []) {
        const product = findMockProductInStore(item.storeSlug, item.productSlug);
        expect(product?.id).toBe(item.productId);
        expect(product?.title).toBe(item.title);
        if (dashboard.role === 'store') expect(item.storeSlug).toBe('adire-atelier');
        total += item.unitPrice.amountMinor * item.quantity;
      }
      expect(entry.amount?.amountMinor).toBe(total);
    }
  }
});

test('HTTP dashboard validation rejects malformed order items', async () => {
  const dashboard = await createMockDashboardApi().readDashboard({ role: 'buyer', section: 'orders' });
  expect(isDashboard(dashboard)).toBe(true);
  for (const orderItems of [null, [{}], [{ ...dashboard.entries[0].orderItems?.[0], quantity: 0 }],
    [{ ...dashboard.entries[0].orderItems?.[0], productSlug: 123 }]]) {
    expect(isDashboard({ ...dashboard, entries: [{ ...dashboard.entries[0], orderItems }] })).toBe(false);
  }
});
