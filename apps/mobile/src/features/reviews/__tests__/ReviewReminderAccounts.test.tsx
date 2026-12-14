import type { DueReviewReminder } from '@kobbi/api-contracts';
import { act } from 'react-test-renderer';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { AccountHarness, buyerReminder, createApi, deferred } from '../testing';

test('ignores a previous account lookup after switching accounts', async () => {
  const api = createApi();
  const buyer = deferred<DueReviewReminder | null>();
  const owner = deferred<DueReviewReminder | null>();
  api.getDueReminder.mockReturnValueOnce(buyer.promise).mockReturnValueOnce(owner.promise);
  const renderer = await renderWithKobbiProviders(<AccountHarness />, { reviewRemindersApi: api });
  await pressElement(findPressableByLabel(renderer, 'Login buyer'));
  await pressElement(findPressableByLabel(renderer, 'Login owner'));
  await act(async () => buyer.resolve(buyerReminder));
  expect(hasText(renderer, 'Ceramic mug')).toBe(false);
  await act(async () => owner.resolve({ ...buyerReminder, id: 'owner-reminder', buyerEmail: 'owner@demo.kobbi.test', productName: 'Owner purchase' }));
  expect(hasText(renderer, 'Owner purchase')).toBe(true);
  expect(hasText(renderer, 'Ceramic mug')).toBe(false);
  await unmountRenderer(renderer);
});

test('ignores a previous account submission after switching and after sign out', async () => {
  const api = createApi();
  const submission = deferred<void>();
  api.submitReview.mockReturnValue(submission.promise);
  api.getDueReminder.mockResolvedValueOnce(buyerReminder).mockResolvedValueOnce(null);
  const renderer = await renderWithKobbiProviders(<AccountHarness />, { reviewRemindersApi: api });
  await pressElement(findPressableByLabel(renderer, 'Login buyer'));
  await pressElement(findPressableByLabel(renderer, '5 stars'));
  await pressElement(findPressableByLabel(renderer, 'Submit review'));
  await pressElement(findPressableByLabel(renderer, 'Login owner'));
  await act(async () => submission.resolve());
  expect(hasText(renderer, 'Thank you for your review')).toBe(false);
  expect(hasText(renderer, 'Ceramic mug')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Logout test'));
  expect(hasText(renderer, 'How was your purchase?')).toBe(false);
  await unmountRenderer(renderer);
});
