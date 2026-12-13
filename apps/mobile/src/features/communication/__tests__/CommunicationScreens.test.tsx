import type { SendChatMessageRequest } from '@kobbi/api-contracts';
import { TextInput } from 'react-native';
import { act } from 'react-test-renderer';
import {
  findPressableByLabel, flushPendingWork, hasText, pressElement, renderWithKobbiProviders, unmountRenderer,
} from '../../../../testing/renderWithKobbiProviders';
import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { ChatComposer } from '../components/ChatComposer';
import { ActivityScreen } from '../screens/ActivityScreen';
import { ConversationScreen } from '../screens/ConversationScreen';
import { ConversationsScreen } from '../screens/ConversationsScreen';

test('buyer and store inboxes show their own support conversations', async () => {
  const buyer = await renderWithKobbiProviders(<ConversationsScreen actor="buyer" />);
  expect(hasText(buyer, 'User–store support')).toBe(true);
  expect(hasText(buyer, 'Buyer support')).toBe(true);
  expect(hasText(buyer, 'Store support: verification')).toBe(false);
  await unmountRenderer(buyer);
  const store = await renderWithKobbiProviders(<ConversationsScreen actor="store" storeSlug="adire-atelier" />);
  expect(hasText(store, 'Store–admin support')).toBe(true);
  expect(hasText(store, 'Buyer support: delivery update')).toBe(false);
  await unmountRenderer(store);
});

test('chat displays named sender and role, sends to demo memory and receives subscribed replies', async () => {
  const workspaceApis = createDemoWorkspaceApis();
  const renderer = await renderWithKobbiProviders(<ConversationScreen actor="buyer" conversationId="demo-store-chat" />, { workspaceApis });
  expect(hasText(renderer, 'Tunde Akin · store_member')).toBe(true);
  await act(async () => renderer.root.findByType(TextInput).props.onChangeText('Thanks for the update'));
  await pressElement(findPressableByLabel(renderer, 'Send message'));
  await flushPendingWork();
  expect(hasText(renderer, 'Thanks for the update')).toBe(true);
  expect(hasText(renderer, 'Sent to demo memory')).toBe(true);
  await act(async () => {
    await workspaceApis.communicationApis.store.sendMessage({ conversationId: 'demo-store-chat', body: 'You are welcome', clientMessageId: 'store-reply' });
  });
  await flushPendingWork();
  expect(hasText(renderer, 'You are welcome')).toBe(true);
  await unmountRenderer(renderer);
});

test('failed sends preserve identifier and body for retry without duplicate submission', async () => {
  const requests: SendChatMessageRequest[] = [];
  const onSend = jest.fn(async (request: SendChatMessageRequest) => {
    requests.push(request);
    if (requests.length === 1) {
      throw new Error('offline');
    }
  });
  const renderer = await renderWithKobbiProviders(<ChatComposer conversationId="demo-store-chat" canReply onSend={onSend} />);
  await act(async () => renderer.root.findByType(TextInput).props.onChangeText('Hello support'));
  await pressElement(findPressableByLabel(renderer, 'Send message'));
  expect(hasText(renderer, 'Not sent')).toBe(true);
  expect(renderer.root.findByType(TextInput).props.editable).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Retry message'));
  expect(requests[1]).toEqual(requests[0]);
  expect(renderer.root.findByType(TextInput).props.value).toBe('');
  await unmountRenderer(renderer);
});

test('unauthorized conversations and empty store scope do not expose other threads', async () => {
  const denied = await renderWithKobbiProviders(<ConversationScreen actor="buyer" conversationId="demo-store-support" />);
  expect(hasText(denied, 'We could not find that')).toBe(true);
  expect(hasText(denied, 'documents needed')).toBe(false);
  await unmountRenderer(denied);
  const empty = await renderWithKobbiProviders(<ConversationsScreen actor="store" storeSlug="glow-lagos" />);
  expect(hasText(empty, 'No conversations yet')).toBe(true);
  expect(hasText(empty, 'ADIRE ATELIER order question')).toBe(false);
  await unmountRenderer(empty);
});

test('activity is visible events, not sensitive surveillance', async () => {
  const renderer = await renderWithKobbiProviders(<ActivityScreen />);
  expect(hasText(renderer, 'Amara Bello')).toBe(true);
  expect(hasText(renderer, 'account signed_in')).toBe(true);
  expect(hasText(renderer, 'No location tracking')).toBe(true);
  expect(hasText(renderer, 'store appearance_updated')).toBe(false);
  await unmountRenderer(renderer);
});

test('read-only chat cannot send and subscriptions are removed on unmount', async () => {
  const workspaceApis = createDemoWorkspaceApis();
  const api = workspaceApis.communicationApis.buyer;
  const unsubscribe = jest.fn();
  workspaceApis.communicationApis.buyer = {
    ...api,
    listConversations: async () => (await api.listConversations()).map(conversation => ({ ...conversation, canReply: false })),
    subscribe: jest.fn(() => unsubscribe),
  };
  const renderer = await renderWithKobbiProviders(<ConversationScreen actor="buyer" conversationId="demo-store-chat" />, { workspaceApis });
  expect(hasText(renderer, 'Read-only: reply permission is not granted')).toBe(true);
  expect(renderer.root.findAllByType(TextInput)).toHaveLength(0);
  await unmountRenderer(renderer);
  expect(unsubscribe).toHaveBeenCalledTimes(1);
});

test('workspace request errors show retry rather than falling back to demo data', async () => {
  const workspaceApis = createDemoWorkspaceApis();
  const api = workspaceApis.communicationApis.buyer;
  const getActivity = jest.fn().mockRejectedValueOnce(new Error('offline')).mockImplementation(() => api.getActivity());
  workspaceApis.communicationApis.buyer = { ...api, getActivity };
  const renderer = await renderWithKobbiProviders(<ActivityScreen />, { workspaceApis });
  expect(hasText(renderer, 'You are offline')).toBe(true);
  expect(hasText(renderer, 'Amara Bello')).toBe(false);
  await pressElement(findPressableByLabel(renderer, 'Try again'));
  expect(hasText(renderer, 'Amara Bello')).toBe(true);
  await unmountRenderer(renderer);
});
