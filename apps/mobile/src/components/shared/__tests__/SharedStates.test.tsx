import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { EmptyState } from '../EmptyState';
import { ErrorScreen } from '../ErrorScreen';

test('renders an empty state with its action', async () => {
  const onPressAction = jest.fn();
  const renderer = await renderWithKobbiProviders(<EmptyState title="Nothing here" message="Try again later." actionLabel="Browse" onPressAction={onPressAction} />);
  expect(hasText(renderer, 'Nothing here')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Browse'));
  expect(onPressAction).toHaveBeenCalledTimes(1);
  await unmountRenderer(renderer);
});

test.each([
  ['offline', 'You are offline'],
  ['serverError', 'Something went wrong'],
  ['notFound', 'We could not find that'],
] as const)('renders the %s error screen with retry', async (errorKind, title) => {
  const onRetry = jest.fn();
  const renderer = await renderWithKobbiProviders(<ErrorScreen errorKind={errorKind} onRetry={onRetry} />);
  expect(hasText(renderer, title)).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Try again'));
  expect(onRetry).toHaveBeenCalledTimes(1);
  await unmountRenderer(renderer);
});
