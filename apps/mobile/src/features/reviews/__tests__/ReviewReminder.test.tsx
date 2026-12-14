import { Modal, TextInput } from 'react-native';
import { act } from 'react-test-renderer';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { AccountScreen } from '../../account/screens/AccountScreen';
import { AccountHarness, createApi, deferred } from '../testing';

test('requires authentication, an adapter and a server-determined due reminder', async () => {
  const api = createApi(null);
  const guest = await renderWithKobbiProviders(<AccountScreen />, { reviewRemindersApi: api });
  expect(api.getDueReminder).not.toHaveBeenCalled();
  expect(hasText(guest, 'How was your purchase?')).toBe(false);
  await unmountRenderer(guest);

  const unavailable = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'buyer' });
  expect(hasText(unavailable, 'How was your purchase?')).toBe(false);
  await unmountRenderer(unavailable);

  const notDue = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'buyer', reviewRemindersApi: api });
  expect(api.getDueReminder).toHaveBeenCalledTimes(1);
  expect(hasText(notDue, 'How was your purchase?')).toBe(false);
  await unmountRenderer(notDue);
});

test('does not display a reminder belonging to another account', async () => {
  const warning = jest.spyOn(console, 'warn').mockImplementation(() => {});
  const api = createApi();
  const renderer = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'store_owner', reviewRemindersApi: api });
  expect(hasText(renderer, 'Ceramic mug')).toBe(false);
  expect(warning).toHaveBeenCalledWith('A review reminder did not match the signed-in account.');
  await unmountRenderer(renderer);
  warning.mockRestore();
});

test('validates rating and shows actual submit failure before successful submission', async () => {
  const api = createApi();
  api.submitReview.mockRejectedValueOnce(new Error('offline'));
  const renderer = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'buyer', reviewRemindersApi: api });
  expect(hasText(renderer, 'Ceramic mug')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Submit review'));
  expect(hasText(renderer, 'Choose a rating')).toBe(true);
  expect(api.submitReview).not.toHaveBeenCalled();
  const rating = findPressableByLabel(renderer, '5 stars');
  await pressElement(rating);
  expect(findPressableByLabel(renderer, '5 stars').props.accessibilityState.checked).toBe(true);
  await act(async () => renderer.root.findByType(TextInput).props.onChangeText('  Lovely mug  '));
  await pressElement(findPressableByLabel(renderer, 'Submit review'));
  expect(hasText(renderer, 'could not be submitted')).toBe(true);
  expect(hasText(renderer, 'Thank you for your review')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Submit review'));
  expect(api.submitReview).toHaveBeenLastCalledWith('reminder-1', { rating: 5, body: 'Lovely mug' });
  expect(hasText(renderer, 'Thank you for your review')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Done'));
  expect(hasText(renderer, 'How was your purchase?')).toBe(false);
  await unmountRenderer(renderer);
});

test.each([
  ['Remind me later', 'snoozeReminder'],
  ["Don't remind me again", 'dismissReminder'],
] as const)('%s persists through the adapter and does not redisplay on remount', async (label, method) => {
  const api = createApi();
  api[method].mockRejectedValueOnce(new Error('offline'));
  const renderer = await renderWithKobbiProviders(<AccountHarness />, { signedInAs: 'buyer', reviewRemindersApi: api });
  await pressElement(findPressableByLabel(renderer, label));
  expect(hasText(renderer, 'Could not update this reminder')).toBe(true);
  await pressElement(findPressableByLabel(renderer, label));
  expect(api[method]).toHaveBeenCalledTimes(2);
  expect(hasText(renderer, 'How was your purchase?')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Toggle account'));
  await pressElement(findPressableByLabel(renderer, 'Toggle account'));
  expect(hasText(renderer, 'How was your purchase?')).toBe(false);
  expect(api.getDueReminder).toHaveBeenCalledTimes(1);
  await unmountRenderer(renderer);
});

test('blocks duplicate submission while the server response is pending', async () => {
  const api = createApi();
  const pending = deferred<void>();
  api.submitReview.mockReturnValue(pending.promise);
  const renderer = await renderWithKobbiProviders(<AccountScreen />, { signedInAs: 'buyer', reviewRemindersApi: api });
  await pressElement(findPressableByLabel(renderer, '4 stars'));
  await pressElement(findPressableByLabel(renderer, 'Submit review'));
  expect(api.submitReview).toHaveBeenCalledTimes(1);
  expect(findPressableByLabel(renderer, 'Remind me later').props.isDisabled).toBe(true);
  await act(async () => renderer.root.findByType(Modal).props.onRequestClose());
  expect(api.snoozeReminder).not.toHaveBeenCalled();
  await act(async () => pending.resolve());
  expect(hasText(renderer, 'Thank you for your review')).toBe(true);
  await unmountRenderer(renderer);
});
