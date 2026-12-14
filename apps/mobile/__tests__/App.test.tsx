import { Dimensions, Keyboard, Platform, type KeyboardEvent } from 'react-native';
import { act } from 'react-test-renderer';
import { KobbiApplication } from '../src/app/KobbiApplication';
import { flushPendingWork, hasTestIdentifier, hasText, findByTestIdentifier, findPressableByLabel, pressElement, renderWithKobbiProviders, unmountRenderer } from '../testing/renderWithKobbiProviders';
import ReactTestRenderer from 'react-test-renderer';
import App from '../App';
import { BottomTabBar } from '../src/app/navigation/BottomTabBar';
import { createCartLineStore } from '../src/features/carts/api/cartLineStore';
import { CartShortcut } from '../src/components/marketplace/CartShortcut';

test('shows onboarding first and opens the marketplace after Get started', async () => {
  let renderer: ReactTestRenderer.ReactTestRenderer | undefined;
  await act(async () => {
    renderer = ReactTestRenderer.create(<App />);
  });
  await flushPendingWork();
  if (!renderer) {
    throw new Error('The application did not render.');
  }
  expect(hasText(renderer, 'Shop independent stores in one place')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Next'));
  await pressElement(findPressableByLabel(renderer, 'Next'));
  expect(hasText(renderer, 'Get started')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Get started'));
  expect(hasTestIdentifier(renderer, 'home-screen')).toBe(true);
  expect(hasTestIdentifier(renderer, 'tab-cart')).toBe(false);
  expect(hasTestIdentifier(renderer, 'tab-search')).toBe(false);
  expect(hasTestIdentifier(renderer, 'tab-explore')).toBe(true);
  await unmountRenderer(renderer);
});

test('swiping the onboarding pager updates the active page', async () => {
  const renderer = await renderWithKobbiProviders(<KobbiApplication />);
  const pager = findByTestIdentifier(renderer, 'onboarding-pager');
  await act(async () => {
    pager.props.onMomentumScrollEnd({ nativeEvent: { contentOffset: { x: Dimensions.get('window').width * 2 } } });
  });
  expect(hasText(renderer, 'Get started')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Go to slide 1'));
  expect(hasText(renderer, 'Next')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Skip introduction'));
  expect(hasTestIdentifier(renderer, 'home-screen')).toBe(true);
  await unmountRenderer(renderer);
});

test('switches tabs and returns home with the Android back button', async () => {
  const renderer = await renderWithKobbiProviders(<KobbiApplication hasSeenOnboarding />);
  await pressElement(findByTestIdentifier(renderer, 'tab-explore'));
  expect(hasTestIdentifier(renderer, 'explore-screen')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Beauty'));
  expect(hasTestIdentifier(renderer, 'category-screen')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Go back'));
  await pressElement(findByTestIdentifier(renderer, 'tab-account'));
  expect(hasTestIdentifier(renderer, 'account-screen')).toBe(true);
  await unmountRenderer(renderer);
});

test('preserves a tab stack when switching and resets it when reselected', async () => {
  const renderer = await renderWithKobbiProviders(<KobbiApplication hasSeenOnboarding />);
  await pressElement(findByTestIdentifier(renderer, 'tab-explore'));
  await pressElement(findPressableByLabel(renderer, 'Beauty'));
  await pressElement(findByTestIdentifier(renderer, 'tab-home'));
  expect(findByTestIdentifier(renderer, 'tab-home').props.accessibilityState.selected).toBe(true);
  await pressElement(findByTestIdentifier(renderer, 'tab-explore'));
  expect(hasTestIdentifier(renderer, 'category-screen')).toBe(true);
  expect(findByTestIdentifier(renderer, 'tab-explore').props.accessibilityState.selected).toBe(true);
  await pressElement(findByTestIdentifier(renderer, 'tab-explore'));
  await flushPendingWork(300);
  expect(hasTestIdentifier(renderer, 'category-screen')).toBe(false);
  expect(hasTestIdentifier(renderer, 'explore-screen')).toBe(true);
  await unmountRenderer(renderer);
});

test('hides the dock for the keyboard, restores it and removes listeners on unmount', async () => {
  const listenerSpy = jest.spyOn(Keyboard, 'addListener');
  try {
    const renderer = await renderWithKobbiProviders(<BottomTabBar />);
    const showEvent = Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const hideEvent = Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';
    const showIndex = listenerSpy.mock.calls.findIndex(([eventName]) => eventName === showEvent);
    const hideIndex = listenerSpy.mock.calls.findIndex(([eventName]) => eventName === hideEvent);
    expect(showIndex).toBeGreaterThanOrEqual(0);
    expect(hideIndex).toBeGreaterThanOrEqual(0);
    const showSubscription = listenerSpy.mock.results[showIndex].value;
    const hideSubscription = listenerSpy.mock.results[hideIndex].value;
    const removeShowSpy = jest.spyOn(showSubscription, 'remove');
    const removeHideSpy = jest.spyOn(hideSubscription, 'remove');
    const keyboardEvent: KeyboardEvent = {
      duration: 0,
      easing: 'keyboard',
      endCoordinates: { screenX: 0, screenY: 500, width: 390, height: 300 },
    };
    await act(async () => {
      listenerSpy.mock.calls[showIndex][1](keyboardEvent);
    });
    expect(hasTestIdentifier(renderer, 'bottom-tab-bar')).toBe(false);
    await act(async () => {
      listenerSpy.mock.calls[hideIndex][1](keyboardEvent);
    });
    expect(hasTestIdentifier(renderer, 'bottom-tab-bar')).toBe(true);
    await unmountRenderer(renderer);
    expect(removeShowSpy).toHaveBeenCalledTimes(1);
    expect(removeHideSpy).toHaveBeenCalledTimes(1);
  } finally {
    listenerSpy.mockRestore();
  }
});

test('keeps the full cart count accessible while capping the badge and updates removals', async () => {
  const cartLineStore = createCartLineStore([{ productIdentifier: 'adire-atelier/test-product', quantity: 120 }]);
  const renderer = await renderWithKobbiProviders(<CartShortcut />, { cartLineStore });
  expect(hasText(renderer, '99+')).toBe(true);
  expect(findPressableByLabel(renderer, 'Cart, 120 items')).toBeTruthy();
  await act(async () => cartLineStore.removeProduct('adire-atelier/test-product'));
  expect(hasText(renderer, '99+')).toBe(false);
  expect(findPressableByLabel(renderer, 'Cart')).toBeTruthy();
  await unmountRenderer(renderer);
});
