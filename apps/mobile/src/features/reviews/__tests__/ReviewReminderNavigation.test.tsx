import type { DueReviewReminder } from '@kobbi/api-contracts';
import { Pressable, Text } from 'react-native';
import { act } from 'react-test-renderer';
import { findPressableByLabel, hasText, pressElement, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { TabNavigator } from '../../../app/navigation/TabNavigator';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { buyerReminder, createApi, deferred } from '../testing';

function NavigationControls() {
  const navigation = useKobbiNavigation();
  return (
    <>
      <Pressable accessibilityLabel="Go to account test" onPress={() => navigation.switchTab('account')}><Text>Account test</Text></Pressable>
      <Pressable accessibilityLabel="Go to home test" onPress={() => navigation.switchTab('home')}><Text>Home test</Text></Pressable>
      <Pressable accessibilityLabel="Cover account test" onPress={() => navigation.navigate({ name: 'SavedItems' })}><Text>Cover test</Text></Pressable>
    </>
  );
}

test('only presents on the active account screen, not an inactive tab or covered screen', async () => {
  const api = createApi();
  const pending = deferred<DueReviewReminder | null>();
  api.getDueReminder.mockReturnValue(pending.promise);
  const renderer = await renderWithKobbiProviders(<><NavigationControls /><TabNavigator /></>, { signedInAs: 'buyer', reviewRemindersApi: api });
  await pressElement(findPressableByLabel(renderer, 'Go to account test'));
  await pressElement(findPressableByLabel(renderer, 'Go to home test'));
  await act(async () => pending.resolve(buyerReminder));
  expect(hasText(renderer, 'How was your purchase?')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Go to account test'));
  expect(hasText(renderer, 'How was your purchase?')).toBe(true);
  await pressElement(findPressableByLabel(renderer, 'Cover account test'));
  expect(hasText(renderer, 'How was your purchase?')).toBe(false);
  await unmountRenderer(renderer);
});
