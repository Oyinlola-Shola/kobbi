import { Appearance, Modal, Text } from 'react-native';
import { act } from 'react-test-renderer';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { AccountScreen } from '../../account/screens/AccountScreen';
import { updateBuyerSettings } from '../api/buyerSettings';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

function ThemeIndicator() {
  const { isDarkMode } = useKobbiTheme();
  return <Text>{isDarkMode ? 'Dark theme active' : 'Light theme active'}</Text>;
}

afterEach(() => {
  updateBuyerSettings({ currency: 'NGN', language: 'English (Nigeria)', displayMode: 'system' });
  jest.restoreAllMocks();
});

test('preferences survive closing settings and remounting Account, without claiming conversion or translations', async () => {
  let renderer = await renderWithKobbiProviders(<AccountScreen />);
  await pressElement(findPressableByLabel(renderer, 'Settings'));
  await pressElement(findPressableByLabel(renderer, 'Currency'));
  expect(hasText(renderer, 'conversion is not available')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'US dollar (USD)'));
  expect(findPressableByLabel(renderer, 'US dollar (USD)').props.accessibilityState.checked).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Back to settings'));
  await pressElement(findPressableByLabel(renderer, 'Language'));
  expect(hasText(renderer, 'translations are not available')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Yoruba'));
  expect(findPressableByLabel(renderer, 'Yoruba').props.accessibilityState.checked).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Back to settings'));
  await pressElement(findPressableByLabel(renderer, 'Close settings'));
  await unmountRenderer(renderer);

  renderer = await renderWithKobbiProviders(<AccountScreen />);
  await pressElement(findPressableByLabel(renderer, 'Settings'));
  expect(hasText(renderer, 'USD')).toBe(true);
  expect(hasText(renderer, 'Yoruba')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Currency'));
  expect(findPressableByLabel(renderer, 'US dollar (USD)').props.accessibilityState.checked).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Back to settings'));
  await pressElement(findPressableByLabel(renderer, 'Language'));
  expect(findPressableByLabel(renderer, 'Yoruba').props.accessibilityState.checked).toBe(true);
  await unmountRenderer(renderer);
});

test('display mode applies an app appearance override and system removes it', async () => {
  const setColorScheme = jest.spyOn(Appearance, 'setColorScheme');
  const renderer = await renderWithKobbiProviders(<AccountScreen />);
  await pressElement(findPressableByLabel(renderer, 'Settings'));
  await pressElement(findPressableByLabel(renderer, 'Display mode'));
  await pressElement(findPressableByLabel(renderer, 'Dark'));
  expect(setColorScheme).toHaveBeenLastCalledWith('dark');
  expect(findPressableByLabel(renderer, 'Dark').props.accessibilityState.checked).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Light'));
  expect(setColorScheme).toHaveBeenLastCalledWith('light');
  await pressElement(findPressableByLabel(renderer, 'System default'));
  expect(setColorScheme).toHaveBeenLastCalledWith('auto');
  await unmountRenderer(renderer);
});

test('changing display mode immediately updates existing app theme consumers', async () => {
  const renderer = await renderWithKobbiProviders(<ThemeIndicator />);
  await act(async () => updateBuyerSettings({ displayMode: 'dark' }));
  expect(hasText(renderer, 'Dark theme active')).toBe(true);
  await act(async () => updateBuyerSettings({ displayMode: 'light' }));
  expect(hasText(renderer, 'Light theme active')).toBe(true);
  await unmountRenderer(renderer);
});

test('settings are available when signed in', async () => {
  const renderer = await renderWithKobbiProviders(<AccountScreen />, { isSignedIn: true });
  await pressElement(findPressableByLabel(renderer, 'Settings'));
  expect(hasText(renderer, 'Your choices last for this app session')).toBe(true);
  await unmountRenderer(renderer);
});

test('help centre expands answers and Android back returns through settings', async () => {
  const renderer = await renderWithKobbiProviders(<AccountScreen />);
  await pressElement(findPressableByLabel(renderer, 'Settings'));
  await pressElement(findPressableByLabel(renderer, 'Currency'));
  await act(async () => renderer.root.findByType(Modal).props.onRequestClose());
  expect(hasText(renderer, 'Your choices last for this app session')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Close settings'));
  await pressElement(findPressableByLabel(renderer, 'Help centre'));
  await pressElement(findPressableByLabel(renderer, 'What is escrow?'));
  expect(hasText(renderer, 'Locked funds cannot be withdrawn')).toBe(true);
  expect(findPressableByLabel(renderer, 'What is escrow?').props.accessibilityState.expanded).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'What is escrow?'));
  expect(hasText(renderer, 'Locked funds cannot be withdrawn')).toBe(false);
  await act(async () => renderer.root.findByType(Modal).props.onRequestClose());
  expect(hasText(renderer, 'What is escrow?')).toBe(false);
  await unmountRenderer(renderer);
});
