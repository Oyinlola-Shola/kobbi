import { Text, TextInput } from 'react-native';
import { act } from 'react-test-renderer';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { useSellerProductsApi } from '../api';
import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { DashboardScreen } from '../../dashboard/screens/DashboardScreen';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';

const request = { role: 'store', storeSlug: 'adire-atelier', section: 'catalog' } as const;

function SessionControls() {
  const { signOut, signIn, session } = useAuthenticationSession();
  const api = useSellerProductsApi();
  return <>
    <Text onPress={() => api.createDraft('adire-atelier', { name: 'Session draft', description: 'Demo', price: { amountMinor: 1, currency: 'NGN' }, quantity: 1, photoUrls: [] })} accessibilityLabel="Seed draft">Seed</Text>
    <Text onPress={signOut} accessibilityLabel="Sign out">Sign out</Text>
    <Text onPress={() => signIn({ email: 'owner@demo.kobbi.test', password: 'KobbiDemo2026!', turnstileToken: '', deviceName: 'test' })} accessibilityLabel="Sign in again">Sign in</Text>
    {session ? <DashboardScreen initialRequest={request} /> : null}
  </>;
}

test('walks an owner through creating, editing and revisiting an unpublished demo draft', async () => {
  const renderer = await renderWithKobbiProviders(<DashboardScreen initialRequest={request} />, { signedInAs: 'store_owner' });
  await pressElement(findPressableByLabel(renderer, 'Create demo draft'));
  await pressElement(findPressableByLabel(renderer, 'Save demo draft'));
  expect(hasText(renderer, 'Enter a product name.')).toBe(true);
  expect(hasText(renderer, 'Enter a valid price')).toBe(true);
  const setField = (label: string, value: string) => {
    const field = renderer.root.findAllByType(TextInput).find(item => item.props.accessibilityLabel === label);
    if (!field) throw new Error(`Missing field ${label}`);
    field.props.onChangeText(value);
  };
  await act(async () => {
    setField('Product name', 'Cotton scarf');
    setField('Description', 'Hand woven');
    setField('Price (NGN)', '123.45');
    setField('Quantity', '4');
    setField('Photo URLs', 'https://example.test/scarf.jpg');
  });
  expect(hasText(renderer, 'Native file upload is not available')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Save demo draft'));
  expect(hasText(renderer, 'Demo draft saved for this session only')).toBe(true);
  expect(hasText(renderer, 'Quantity: 4')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Edit Cotton scarf'));
  await act(async () => { setField('Product name', 'Updated scarf'); setField('Quantity', '7'); });
  await pressElement(findPressableByLabel(renderer, 'Save demo draft'));
  expect(hasText(renderer, 'Quantity: 7')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  await pressElement(findPressableByLabel(renderer, 'Overview'));
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  await pressElement(findPressableByLabel(renderer, 'Catalog'));
  expect(hasText(renderer, 'Updated scarf')).toBe(true);
  expect(hasText(renderer, 'Not published')).toBe(true);
  await unmountRenderer(renderer);
});

test('does not expose management for an unsigned-in user or disabled capability', async () => {
  const unsigned = await renderWithKobbiProviders(<DashboardScreen initialRequest={request} />);
  expect(hasText(unsigned, 'Create demo draft')).toBe(false);
  await unmountRenderer(unsigned);
  const apis = createDemoWorkspaceApis();
  const readDashboard = apis.dashboardApi.readDashboard;
  apis.dashboardApi = { readDashboard: async query => {
    const result = await readDashboard(query);
    return { ...result, capabilities: result.capabilities.map(item => item.section === 'catalog' ? { ...item, enabled: false } : item) };
  } };
  const disabled = await renderWithKobbiProviders(<DashboardScreen initialRequest={request} />, { signedInAs: 'store_owner', workspaceApis: apis });
  expect(hasText(disabled, 'Manage products')).toBe(false);
  await unmountRenderer(disabled);
});

test('connected mode explicitly reports that the adapter is unavailable', async () => {
  const apis = createDemoWorkspaceApis();
  apis.mode = 'http';
  const readDashboard = apis.dashboardApi.readDashboard;
  apis.dashboardApi = { readDashboard: async query => ({ ...await readDashboard(query), dataMode: 'live' }) };
  const renderer = await renderWithKobbiProviders(<DashboardScreen initialRequest={request} />, { signedInAs: 'store_owner', workspaceApis: apis });
  expect(hasText(renderer, 'Seller product management is not available in connected mode')).toBe(true);
  expect(hasText(renderer, 'Create demo draft')).toBe(false);
  expect(hasText(renderer, 'No product was saved or published')).toBe(true);
  await unmountRenderer(renderer);
});

test('signing out discards the session-only demo drafts', async () => {
  const renderer = await renderWithKobbiProviders(<SessionControls />);
  await pressElement(findPressableByLabel(renderer, 'Sign in again'));
  await pressElement(findPressableByLabel(renderer, 'Seed draft'));
  await pressElement(findPressableByLabel(renderer, 'Sign out'));
  await pressElement(findPressableByLabel(renderer, 'Sign in again'));
  expect(hasText(renderer, 'No demo drafts yet')).toBe(true);
  expect(hasText(renderer, 'Session draft')).toBe(false);
  await unmountRenderer(renderer);
});
