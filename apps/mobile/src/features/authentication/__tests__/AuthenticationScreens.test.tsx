import { KobbiApplication } from '../../../app/KobbiApplication';
import { createMockAuthenticationService } from '../api/mockAuthenticationService';
import { CreateAccountScreen } from '../screens/CreateAccountScreen';
import { SignInScreen } from '../screens/SignInScreen';
import { validateCreateAccountForm, validateSignInForm } from '../validation/authenticationFormValidation';
import { act } from 'react-test-renderer';
import { findByTestIdentifier, findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import type { ReactTestRenderer } from 'react-test-renderer';
import { createHttpWorkspaceApis } from '../../dashboard/api/createHttpWorkspaceApis';
import { AccountScreen } from '../../account/screens/AccountScreen';

async function typeIntoField(renderer: ReactTestRenderer, fieldLabel: string, text: string) {
  const field = renderer.root.findAll(node => node.props.accessibilityLabel === fieldLabel && typeof node.props.onChangeText === 'function')[0];
  await act(async () => {
    field.props.onChangeText(text);
  });
}

test('validates the sign in form for the user', () => {
  expect(validateSignInForm({ email: '', password: '' })).toEqual({ email: 'Enter your email address.', password: 'Enter your password.' });
  expect(validateSignInForm({ email: 'buyer@example.com', password: 'secret' })).toEqual({});
  expect(validateCreateAccountForm({ name: 'Ada', email: 'ada@example.com', password: 'short', passwordConfirmation: 'other' })).toEqual({
    password: 'Use at least 12 characters.',
    passwordConfirmation: 'Passwords do not match.',
  });
});

test('shows inline errors on the sign in screen', async () => {
  const renderer = await renderWithKobbiProviders(<SignInScreen />);
  expect(hasText(renderer, 'Sign in to Kobbi')).toBe(true);
  expect(hasText(renderer, 'Or create an account')).toBe(true);
  await pressElement(findByTestIdentifier(renderer, 'sign-in-continue'));
  expect(hasText(renderer, 'Enter your email address.')).toBe(true);
  await unmountRenderer(renderer);
});

test.each([
  ['buyer', 'Your account, at a glance'],
  ['owner', 'Store scope: adire-atelier'],
  ['admin', 'Ordinary admins cannot create administrators'],
  ['superadmin', 'Create demo administrator'],
])('seeded %s credentials pass the normal sign-in form and open the matching dashboard', async (account, expected) => {
  const renderer = await renderWithKobbiProviders(<KobbiApplication hasSeenOnboarding authenticationService={createMockAuthenticationService(0)} />);
  await pressElement(findByTestIdentifier(renderer, 'tab-account'));
  await pressElement(findPressableByLabel(renderer, 'Sign in'));
  expect(hasText(renderer, 'Continue as demo')).toBe(false);
  await typeIntoField(renderer, 'Email', `${account}@demo.kobbi.test`);
  await typeIntoField(renderer, 'Password', 'KobbiDemo2026!');
  await pressElement(findByTestIdentifier(renderer, 'sign-in-continue'));
  expect(hasText(renderer, expected)).toBe(true);
  await unmountRenderer(renderer);
});

test('rejects incorrect seeded credentials without entering a dashboard', async () => {
  const renderer = await renderWithKobbiProviders(<SignInScreen />);
  await typeIntoField(renderer, 'Email', 'admin@demo.kobbi.test');
  await typeIntoField(renderer, 'Password', 'incorrect-password');
  await pressElement(findByTestIdentifier(renderer, 'sign-in-continue'));
  expect(hasText(renderer, 'The email or password you entered is incorrect.')).toBe(true);
  expect(hasText(renderer, 'Demo data')).toBe(false);
  await unmountRenderer(renderer);
});

test('the signed-in buyer account shows buyer tools but no seller or administrator entries', async () => {
  const renderer = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'buyer' });
  expect(hasText(renderer, 'Buyer dashboard')).toBe(true);
  expect(hasText(renderer, 'Messages and support')).toBe(true);
  expect(hasText(renderer, 'Seller dashboard')).toBe(false);
  expect(hasText(renderer, 'Store appearance')).toBe(false);
  expect(hasText(renderer, 'Admin workspace')).toBe(false);
  expect(hasText(renderer, 'Superadmin workspace')).toBe(false);
  await unmountRenderer(renderer);
});

test('HTTP workspace configuration cannot silently use seeded mock authentication', async () => {
  const workspaceApis = createHttpWorkspaceApis({ apiOrigin: 'https://api.example.test', getAccessToken: async () => null });
  await expect(renderWithKobbiProviders(<KobbiApplication hasSeenOnboarding workspaceApis={workspaceApis} />))
    .rejects.toThrow('HTTP workspaces require an explicit authentication service.');
});

test('creates an account and asks the user to verify their email', async () => {
  const renderer = await renderWithKobbiProviders(<CreateAccountScreen />);
  await typeIntoField(renderer, 'Name', 'Ada Lovelace');
  await typeIntoField(renderer, 'Email', 'ada@example.com');
  await typeIntoField(renderer, 'Password', 'a long password');
  await typeIntoField(renderer, 'Confirm password', 'a different one');
  await pressElement(findByTestIdentifier(renderer, 'create-account-submit'));
  expect(hasText(renderer, 'Passwords do not match.')).toBe(true);
  await typeIntoField(renderer, 'Confirm password', 'a long password');
  await pressElement(findByTestIdentifier(renderer, 'create-account-submit'));
  expect(hasText(renderer, 'Check your email')).toBe(true);
  await unmountRenderer(renderer);
});
