import { KobbiApplication } from '../../../app/KobbiApplication';
import { createMockAuthenticationService } from '../api/mockAuthenticationService';
import { CreateAccountScreen } from '../screens/CreateAccountScreen';
import { SignInScreen } from '../screens/SignInScreen';
import { validateCreateAccountForm, validateSignInForm } from '../validation/authenticationFormValidation';
import { act } from 'react-test-renderer';
import { findByTestIdentifier, findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import type { ReactTestRenderer } from 'react-test-renderer';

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

test('signs in from the account tab and shows the seller entry', async () => {
  const renderer = await renderWithKobbiProviders(<KobbiApplication hasSeenOnboarding authenticationService={createMockAuthenticationService(0)} />);
  await pressElement(findByTestIdentifier(renderer, 'tab-account'));
  await pressElement(findPressableByLabel(renderer, 'Sign in'));
  await typeIntoField(renderer, 'Email', 'ada.lovelace@example.com');
  await typeIntoField(renderer, 'Password', 'a long password');
  await pressElement(findByTestIdentifier(renderer, 'sign-in-continue'));
  expect(hasText(renderer, 'Hi, Ada')).toBe(true);
  expect(hasText(renderer, 'Store appearance: ADIRE ATELIER')).toBe(true);
  expect(hasText(renderer, 'Store appearance: Glow Lagos')).toBe(true);
  await unmountRenderer(renderer);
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
