import { Text } from 'react-native';
import { useNavigationState } from '../../../app/navigation/NavigationContext';
import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { AccountScreen } from '../../account/screens/AccountScreen';
import { timeOfDayGreeting } from '../components/greeting';
import { DashboardScreen } from '../screens/DashboardScreen';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';

function NavigationRoute() {
  const state = useNavigationState();
  const stack = state.stacks[state.activeTab];
  return <Text>{JSON.stringify(stack[stack.length - 1].route)}</Text>;
}

test.each([
  [0, 'morning'], [11, 'morning'], [12, 'afternoon'], [16, 'afternoon'], [17, 'evening'], [23, 'evening'],
])('uses local hour %i for the %s greeting', (hour, period) => {
  expect(timeOfDayGreeting('Tunde', new Date(2026, 0, 1, hour))).toBe(`Good ${period}, Tunde`);
});

test('personalizes account and seller dashboard while keeping buyer actions', async () => {
  const account = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'store_owner' });
  expect(hasText(account, timeOfDayGreeting('Tunde Akin'))).toBe(true);
  expect(hasText(account, 'Buyer dashboard')).toBe(true);
  expect(hasText(account, 'Orders')).toBe(true);
  expect(hasText(account, 'Saved items')).toBe(true);
  expect(hasText(account, 'Seller dashboard: glow-lagos')).toBe(true);
  await unmountRenderer(account);
  const seller = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'overview' }} />, { signedInAs: 'store_owner' });
  expect(hasText(seller, timeOfDayGreeting('Tunde Akin'))).toBe(true);
  expect(hasText(seller, 'Preview: this dashboard shows sample data')).toBe(true);
  await unmountRenderer(seller);
});

test('menu opens and closes and switches to demo catalog management', async () => {
  const renderer = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'overview' }} />, { signedInAs: 'store_owner' });
  expect(hasText(renderer, 'Dashboard menu')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  expect(hasText(renderer, 'Dashboard menu')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Close dashboard menu'));
  expect(hasText(renderer, 'Dashboard menu')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  await pressElement(findPressableByLabel(renderer, 'Catalog'));
  expect(hasText(renderer, 'Dashboard menu')).toBe(false);
  expect(hasText(renderer, 'Create demo draft')).toBe(true);
  expect(hasText(renderer, 'not published or visible to buyers')).toBe(true);
  await unmountRenderer(renderer);
});

test('messages menu retains the seller store scope', async () => {
  const renderer = await renderWithKobbiProviders(<><DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'overview' }} /><NavigationRoute /></>);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  await pressElement(findPressableByLabel(renderer, 'Messages'));
  expect(hasText(renderer, '"name":"Conversations","actor":"store","storeSlug":"adire-atelier"')).toBe(true);
  await unmountRenderer(renderer);
});

test('seller order preview is demo-only and retains order and store scope', async () => {
  const renderer = await renderWithKobbiProviders(<><DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'orders' }} /><NavigationRoute /></>, { signedInAs: 'store_owner' });
  await pressElement(findPressableByLabel(renderer, 'Preview order SO-7312'));
  expect(hasText(renderer, '"name":"OrderPreview","role":"store","storeSlug":"adire-atelier","orderId":"store-order-1"')).toBe(true);
  await unmountRenderer(renderer);
  const apis = createDemoWorkspaceApis();
  apis.mode = 'http';
  const connected = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'orders' }} />, { signedInAs: 'store_owner', workspaceApis: apis });
  expect(hasText(connected, 'Preview order SO-7312')).toBe(false);
  expect(hasText(connected, 'Preview: this dashboard shows sample data')).toBe(true);
  await unmountRenderer(connected);
});

test('disabled server capabilities cannot be selected or bypassed through shortcuts', async () => {
  const apis = createDemoWorkspaceApis();
  const readDashboard = apis.dashboardApi.readDashboard;
  apis.dashboardApi = { readDashboard: async request => {
    const result = await readDashboard(request);
    return { ...result, capabilities: result.capabilities.map(capability => ({
      ...capability, enabled: capability.section === 'messages' || capability.section === 'appearance' ? false : capability.enabled,
    })) };
  } };
  const renderer = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'overview' }} />, { workspaceApis: apis });
  expect(hasText(renderer, 'Store support inbox')).toBe(false);
  expect(hasText(renderer, 'Store appearance editor')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  const messages = findPressableByLabel(renderer, 'Messages');
  expect(messages.props.accessibilityState.disabled).toBe(true);
  await pressElement(messages);
  expect(hasText(renderer, 'Dashboard menu')).toBe(true);
  await unmountRenderer(renderer);
});

test('seller account opens buyer messages with buyer identity', async () => {
  const renderer = await renderWithKobbiProviders(<><AccountScreen /><NavigationRoute /></>, { signedInAs: 'store_owner' });
  await pressElement(findPressableByLabel(renderer, 'Messages and support'));
  expect(hasText(renderer, '"name":"Conversations","actor":"buyer"')).toBe(true);
  await unmountRenderer(renderer);
});
