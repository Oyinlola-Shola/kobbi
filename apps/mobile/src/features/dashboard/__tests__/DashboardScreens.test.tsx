import { act } from 'react-test-renderer';
import { TextInput } from 'react-native';
import {
  findPressableByLabel, flushPendingWork, hasText, pressElement, renderWithKobbiProviders, unmountRenderer,
} from '../../../../testing/renderWithKobbiProviders';
import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { AdministrationScreen } from '../screens/AdministrationScreen';
import { DashboardScreen } from '../screens/DashboardScreen';

test('buyer starter switches to delivery tracking with explicit demo data', async () => {
  const renderer = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'buyer', section: 'overview' }} />);
  expect(hasText(renderer, 'Demo data')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  await pressElement(findPressableByLabel(renderer, 'Delivery tracking'));
  expect(hasText(renderer, 'Delivery tracking')).toBe(true);
  expect(hasText(renderer, 'Your activity history')).toBe(true);
  await unmountRenderer(renderer);
});

test('seller starter remains store-scoped and does not expose foreign store records', async () => {
  const renderer = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'store', storeSlug: 'adire-atelier', section: 'overview' }} />);
  expect(hasText(renderer, 'Store scope: adire-atelier')).toBe(true);
  expect(hasText(renderer, 'Store support inbox')).toBe(true);
  await unmountRenderer(renderer);
  const denied = await renderWithKobbiProviders(<DashboardScreen initialRequest={{ role: 'store', storeSlug: 'another-store', section: 'overview' }} />);
  expect(hasText(denied, 'We could not find that')).toBe(true);
  expect(hasText(denied, 'Indigo table runner')).toBe(false);
  expect(hasText(denied, 'Store support inbox')).toBe(false);
  await unmountRenderer(denied);
});

test('ordinary admin sees selected permissions without administrator creation or finance access', async () => {
  const renderer = await renderWithKobbiProviders(<AdministrationScreen role="admin" />);
  expect(hasText(renderer, 'Ordinary admins cannot create administrators')).toBe(true);
  expect(hasText(renderer, 'support.reply')).toBe(true);
  expect(hasText(renderer, 'Create demo admin')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Open dashboard menu'));
  const finance = findPressableByLabel(renderer, 'Finance');
  expect(finance.props.isDisabled ?? finance.props.accessibilityState?.disabled).toBe(true);
  await unmountRenderer(renderer);
});

test('superadmin can create only a demo admin with selected allowlisted grants and named audit history', async () => {
  const workspaceApis = createDemoWorkspaceApis();
  const renderer = await renderWithKobbiProviders(<AdministrationScreen role="superadmin" />, { workspaceApis });
  const inputs = renderer.root.findAllByType(TextInput);
  await act(async () => {
    inputs.find(input => input.props.accessibilityLabel === 'Administrator name')!.props.onChangeText('Demo Reviewer');
    inputs.find(input => input.props.accessibilityLabel === 'Administrator email')!.props.onChangeText('reviewer@example.test');
  });
  await pressElement(findPressableByLabel(renderer, 'Select: users.view'));
  await pressElement(findPressableByLabel(renderer, 'Create demo admin'));
  await flushPendingWork();
  expect(hasText(renderer, 'Demo Reviewer')).toBe(true);
  expect(hasText(renderer, 'Nneka Obi')).toBe(true);
  const accounts = await workspaceApis.administratorApis.superadmin.listAdministrators();
  expect(accounts.find(account => account.displayName === 'Demo Reviewer')).toMatchObject({ role: 'admin', permissions: ['users.view'] });
  expect(await workspaceApis.administratorApis.superadmin.getAuditLog()).toEqual(expect.arrayContaining([expect.objectContaining({ actorName: 'Nneka Obi', outcome: 'success' })]));
  await unmountRenderer(renderer);
});
