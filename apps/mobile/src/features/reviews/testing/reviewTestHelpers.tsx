import type { DueReviewReminder, ReviewRemindersApi } from '@kobbi/api-contracts';
import { mockLoginAccounts, type MockLoginRole } from '@kobbi/mock-catalog';
import { useState } from 'react';
import { Pressable, Text } from 'react-native';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { AccountScreen } from '../../account/screens/AccountScreen';

export const buyerReminder: DueReviewReminder = {
  id: 'reminder-1',
  buyerEmail: 'buyer@demo.kobbi.test',
  productName: 'Ceramic mug',
  storeName: 'The pottery',
};

export function createApi(reminder: DueReviewReminder | null = buyerReminder): jest.Mocked<ReviewRemindersApi> {
  return {
    getDueReminder: jest.fn().mockResolvedValue(reminder),
    snoozeReminder: jest.fn().mockResolvedValue(undefined),
    dismissReminder: jest.fn().mockResolvedValue(undefined),
    submitReview: jest.fn().mockResolvedValue(undefined),
  };
}

export function deferred<T>() {
  let resolve!: (value: T) => void;
  const promise = new Promise<T>(complete => { resolve = complete; });
  return { promise, resolve };
}

export function AccountHarness() {
  const { signIn, signOut } = useAuthenticationSession();
  const [shown, setShown] = useState(true);
  const login = (role: MockLoginRole) => {
    const account = mockLoginAccounts.find(candidate => candidate.role === role);
    if (!account) {
      throw new Error('Missing test account');
    }
    return signIn({ email: account.email, password: account.password, turnstileToken: '', deviceName: 'test' });
  };
  return (
    <>
      <Pressable accessibilityLabel="Login buyer" onPress={() => login('buyer')}><Text>Login buyer</Text></Pressable>
      <Pressable accessibilityLabel="Login owner" onPress={() => login('store_owner')}><Text>Login owner</Text></Pressable>
      <Pressable accessibilityLabel="Logout test" onPress={signOut}><Text>Logout test</Text></Pressable>
      <Pressable accessibilityLabel="Toggle account" onPress={() => setShown(value => !value)}><Text>Toggle account</Text></Pressable>
      {shown ? <AccountScreen /> : null}
    </>
  );
}
