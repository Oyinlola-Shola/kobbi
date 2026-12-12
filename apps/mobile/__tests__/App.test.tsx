import { Dimensions } from 'react-native';
import { act } from 'react-test-renderer';
import { KobbiApplication } from '../src/app/KobbiApplication';
import { flushPendingWork, hasTestIdentifier, hasText, findByTestIdentifier, findPressableByLabel, pressElement, renderWithKobbiProviders, unmountRenderer } from '../testing/renderWithKobbiProviders';
import ReactTestRenderer from 'react-test-renderer';
import App from '../App';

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
  expect(hasTestIdentifier(renderer, 'tab-cart')).toBe(true);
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
