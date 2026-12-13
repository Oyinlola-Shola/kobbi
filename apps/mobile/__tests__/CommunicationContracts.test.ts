import { createMockAdministratorManagementApi, createMockCatalogApi, createMockCommunicationWorkspace, demoCommunicationActors, findMockStoreCommunicationActor } from '@kobbi/mock-catalog';
import { createHttpWorkspaceApis } from '../src/features/dashboard/api/createHttpWorkspaceApis';

test('starting a store conversation is idempotent and preserves membership and named senders', async () => {
  const workspace = createMockCommunicationWorkspace();
  const buyer = workspace.forActor(demoCommunicationActors.buyer);
  const recipient = findMockStoreCommunicationActor('glow-lagos');
  if (!recipient) {
    throw new Error('The test store owner is missing.');
  }
  const [first, repeated] = await Promise.all([
    buyer.startStoreConversation({ storeSlug: 'glow-lagos' }),
    buyer.startStoreConversation({ storeSlug: 'glow-lagos' }),
  ]);
  expect(first.id).toBe(repeated.id);
  expect(first.storeSlug).toBe('glow-lagos');
  expect((await buyer.listConversations()).filter(item => item.storeSlug === 'glow-lagos')).toHaveLength(1);
  const message = await buyer.sendMessage({ conversationId: first.id, body: 'Do you have this in stock?', clientMessageId: 'first-question' });
  expect(message.sender.displayName).toBe(demoCommunicationActors.buyer.displayName);
  expect((await workspace.forActor(recipient).listMessages(first.id))[0].id).toBe(message.id);
  await expect(workspace.forActor(demoCommunicationActors.seller).listMessages(first.id)).rejects.toMatchObject({ status: 404 });
  expect((await buyer.getActivity()).filter(event => event.action === 'conversation.started')).toHaveLength(1);
  expect((await buyer.startStoreConversation({ storeSlug: 'adire-atelier' })).id).toBe('demo-store-chat');
  await expect(buyer.startStoreConversation({ storeSlug: 'missing-store' })).rejects.toMatchObject({ status: 404 });
  await expect(workspace.forActor(recipient).startStoreConversation({ storeSlug: 'glow-lagos' })).rejects.toMatchObject({ status: 403 });
});

test('the HTTP conversation start uses authenticated store scope and validates the response', async () => {
  const conversation = await createMockCommunicationWorkspace().forActor(demoCommunicationActors.buyer).startStoreConversation({ storeSlug: 'glow-lagos' });
  const fetchImplementation = jest.fn().mockResolvedValue({ ok: true, json: async () => ({ data: conversation }) });
  const apis = createHttpWorkspaceApis({ apiOrigin: 'https://api.example.test', getAccessToken: async () => 'test-token', fetchImplementation });
  expect(await apis.communicationApis.buyer.startStoreConversation({ storeSlug: 'glow-lagos' })).toEqual(conversation);
  expect(fetchImplementation).toHaveBeenCalledWith('https://api.example.test/api/v1/stores/glow-lagos/conversations', expect.objectContaining({
    method: 'POST', headers: expect.objectContaining({ Authorization: 'Bearer test-token' }),
  }));
  fetchImplementation.mockResolvedValueOnce({ ok: true, json: async () => ({ data: {} }) });
  await expect(apis.communicationApis.buyer.startStoreConversation({ storeSlug: 'glow-lagos' })).rejects.toThrow('invalid response');
});

test('mock appearance reads and writes enforce the current account owned-store scope', async () => {
  let ownedStoreSlugs: string[] = [];
  const api = createMockCatalogApi(new Map(), () => ownedStoreSlugs);
  const appearance = { themeTemplate: 'minimal', colorTheme: 'sage' } as const;
  await expect(api.getEditableStoreAppearance('adire-atelier')).rejects.toMatchObject({ httpStatusCode: 403 });
  await expect(api.updateStoreAppearance('adire-atelier', appearance)).rejects.toMatchObject({ httpStatusCode: 403 });
  ownedStoreSlugs = ['adire-atelier'];
  expect(await api.updateStoreAppearance('adire-atelier', appearance)).toEqual(appearance);
  ownedStoreSlugs = [];
  await expect(api.updateStoreAppearance('adire-atelier', appearance)).rejects.toMatchObject({ httpStatusCode: 403 });
});

test('messages retain the individual sender and retries do not duplicate the conversation log', async () => {
  const workspace = createMockCommunicationWorkspace();
  const buyer = workspace.forActor(demoCommunicationActors.buyer);
  const admin = workspace.forActor(demoCommunicationActors.admin);
  const onMessage = jest.fn();
  const unsubscribe = buyer.subscribe(onMessage);
  const request = { conversationId: 'demo-buyer-support', body: 'I can help with this delivery.', clientMessageId: 'send-1' };
  const first = await admin.sendMessage(request);
  const repeated = await admin.sendMessage(request);
  expect(repeated.id).toBe(first.id);
  expect(first.sender.displayName).toBe(demoCommunicationActors.admin.displayName);
  expect(first.sender.role).toBe('admin');
  expect(first.sender.permissions).toBeUndefined();
  expect(first.sequence).toBe(3);
  expect(onMessage).toHaveBeenCalledTimes(1);
  expect((await buyer.listMessages(request.conversationId)).filter(message => message.id === first.id)).toHaveLength(1);
  await expect(admin.sendMessage({ ...request, body: 'A different reply' })).rejects.toMatchObject({ status: 409 });
  unsubscribe();
  await admin.sendMessage({ ...request, clientMessageId: 'send-2' });
  expect(onMessage).toHaveBeenCalledTimes(1);
});

test('conversation membership and support permissions restrict reads, sends and events', async () => {
  const workspace = createMockCommunicationWorkspace();
  const buyer = workspace.forActor(demoCommunicationActors.buyer);
  const seller = workspace.forActor(demoCommunicationActors.seller);
  const admin = workspace.forActor({ ...demoCommunicationActors.admin, permissions: [] });
  const onBuyerMessage = jest.fn();
  const unsubscribe = buyer.subscribe(onBuyerMessage);
  await expect(buyer.listMessages('demo-store-support')).rejects.toMatchObject({ status: 404 });
  await expect(buyer.sendMessage({ conversationId: 'demo-store-support', body: 'Unauthorized', clientMessageId: 'unauthorized' })).rejects.toMatchObject({ status: 404 });
  await expect(admin.sendMessage({ conversationId: 'demo-buyer-support', body: 'Denied', clientMessageId: 'denied' })).rejects.toMatchObject({ status: 403 });
  expect((await admin.listConversations()).every(conversation => !conversation.canReply)).toBe(true);
  await seller.sendMessage({ conversationId: 'demo-store-support', body: 'Verification question', clientMessageId: 'seller-support' });
  expect(onBuyerMessage).not.toHaveBeenCalled();
  unsubscribe();
});

test('activity is scoped and messages are copied rather than exposing mutable log records', async () => {
  const workspace = createMockCommunicationWorkspace();
  const buyer = workspace.forActor(demoCommunicationActors.buyer);
  const admin = workspace.forActor(demoCommunicationActors.admin);
  await buyer.sendMessage({ conversationId: 'demo-store-chat', body: 'My question', clientMessageId: 'buyer-question' });
  const activity = await buyer.getActivity();
  expect(activity.every(event => event.actorId === demoCommunicationActors.buyer.id)).toBe(true);
  expect(activity[0].action).toBe('conversation.message_sent');
  expect((await admin.getActivity()).some(event => event.actorId === demoCommunicationActors.seller.id)).toBe(true);
  const messages = await buyer.listMessages('demo-store-chat');
  messages[0].body = 'Changed locally';
  messages[0].sender.displayName = 'Changed locally';
  const persisted = await buyer.listMessages('demo-store-chat');
  expect(persisted[0].body).not.toBe('Changed locally');
  expect(persisted[0].sender.displayName).toBe(demoCommunicationActors.buyer.displayName);
  await expect(buyer.sendMessage({ conversationId: 'demo-store-chat', body: ' ', clientMessageId: 'empty' })).rejects.toMatchObject({ status: 422 });
});

test('superadmin creates ordinary administrators with selected permissions and named audit history', async () => {
  const api = createMockAdministratorManagementApi('superadmin');
  const account = await api.createAdministrator({ displayName: 'Demo reviewer', email: 'reviewer@example.test', permissions: ['stores.view', 'moderation.manage'] });
  expect(account.role).toBe('admin');
  expect(account.permissions).toEqual(['stores.view', 'moderation.manage']);
  const changed = await api.updateAdministratorPermissions(account.id, ['stores.view']);
  expect(changed.permissions).toEqual(['stores.view']);
  expect((await api.listAdministrators()).some(administrator => administrator.id === account.id)).toBe(true);
  expect((await api.getAuditLog()).map(event => event.action)).toEqual(['administrator.permissions_updated', 'administrator.created']);
  expect((await api.getAuditLog()).every(event => event.actorName === demoCommunicationActors.superadmin.displayName)).toBe(true);
  await expect(api.createAdministrator({ displayName: 'Duplicate', email: 'reviewer@example.test', permissions: [] })).rejects.toMatchObject({ status: 409 });
  await expect(api.updateAdministratorPermissions(demoCommunicationActors.superadmin.id, [])).rejects.toMatchObject({ status: 403 });
});

test('ordinary administrators cannot create administrators or grant permissions', async () => {
  const api = createMockAdministratorManagementApi('admin');
  expect((await api.getAccess()).canManageAdministrators).toBe(false);
  await expect(api.listAdministrators()).rejects.toMatchObject({ status: 403 });
  await expect(api.createAdministrator({ displayName: 'Denied', email: 'denied@example.test', permissions: ['finance.view'] })).rejects.toMatchObject({ status: 403 });
  await expect(api.updateAdministratorPermissions(demoCommunicationActors.admin.id, ['finance.view'])).rejects.toMatchObject({ status: 403 });
  const events = await api.getAuditLog();
  expect(events).toHaveLength(3);
  expect(events.every(event => event.outcome === 'denied' && event.actorName === demoCommunicationActors.admin.displayName)).toBe(true);
});
