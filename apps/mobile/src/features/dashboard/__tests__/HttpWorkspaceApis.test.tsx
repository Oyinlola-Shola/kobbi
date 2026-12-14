import type { ChatMessage, CommunicationEvent, SendChatMessageRequest } from '@kobbi/api-contracts';
import { createDemoWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { hasText, renderWithKobbiProviders, unmountRenderer } from '../../../../testing/renderWithKobbiProviders';
import { createHttpWorkspaceApis } from '../api/createHttpWorkspaceApis';
import { AdministrationScreen } from '../screens/AdministrationScreen';
import { InvalidWorkspaceResponseError, WorkspaceConfigurationError, WorkspaceHttpError } from '../../../errors';
import { WorkspaceHttpError as ExportedWorkspaceHttpError } from '../api';

function response(data: unknown, status = 200): Response {
  return { ok: status >= 200 && status < 300, status, json: async () => ({ data }) } as Response;
}

const message: ChatMessage = {
  id: 'server-message', conversationId: 'conversation/one', body: 'Hello',
  sequence: 1, sender: { id: 'server-user', displayName: 'Server actor', role: 'buyer' },
  sentAt: '2026-12-13T10:00:00Z', delivery: 'sent',
};

function setup() {
  const fetchImplementation = jest.fn<ReturnType<typeof fetch>, Parameters<typeof fetch>>();
  const getAccessToken = jest.fn(async () => 'test-access-token');
  const apis = createHttpWorkspaceApis({ apiOrigin: 'https://api.example.test', getAccessToken, fetchImplementation });
  return { apis, fetchImplementation, getAccessToken };
}

test('configured HTTP adapters use authenticated shared endpoints and never submit sender identity', async () => {
  const { apis, fetchImplementation, getAccessToken } = setup();
  fetchImplementation.mockResolvedValue(response(message));
  const forgedRequest = {
    conversationId: 'conversation/one', body: 'Hello', clientMessageId: 'stable-intent',
    sender: { displayName: 'Forged admin', role: 'superadmin' },
  } as SendChatMessageRequest;
  expect(await apis.communicationApis.buyer.sendMessage(forgedRequest)).toEqual(message);
  const [url, options] = fetchImplementation.mock.calls[0];
  expect(url).toBe('https://api.example.test/api/v1/conversations/conversation%2Fone/messages');
  expect(options).toMatchObject({ method: 'POST', headers: { Authorization: 'Bearer test-access-token' } });
  expect(JSON.parse(String(options?.body))).toEqual({ conversationId: 'conversation/one', body: 'Hello', clientMessageId: 'stable-intent' });
  expect(getAccessToken).toHaveBeenCalledTimes(1);
  expect(apis.communicationApis.admin).toBe(apis.communicationApis.buyer);
});

test('HTTP status and malformed responses reject rather than falling back to mock records', async () => {
  expect(ExportedWorkspaceHttpError).toBe(WorkspaceHttpError);
  const { apis, fetchImplementation } = setup();
  fetchImplementation.mockResolvedValueOnce(response(null, 403)).mockResolvedValueOnce(response({ invalid: true }));
  await expect(apis.dashboardApi.readDashboard({ role: 'buyer', section: 'overview' })).rejects.toBeInstanceOf(WorkspaceHttpError);
  await expect(apis.communicationApis.buyer.listConversations()).rejects.toBeInstanceOf(InvalidWorkspaceResponseError);
  const noTokenFetch = jest.fn();
  const noToken = createHttpWorkspaceApis({
    apiOrigin: 'https://api.example.test', getAccessToken: async () => null, fetchImplementation: noTokenFetch,
  });

  await expect(noToken.administratorApis.admin.getAccess()).rejects.toMatchObject({ httpStatusCode: 401 });
  expect(noTokenFetch).not.toHaveBeenCalled();
});

test('invalid workspace configuration uses the shared error class', () => {
  expect(() => createHttpWorkspaceApis({
    apiOrigin: 'http://api.example.test',
    getAccessToken: async () => null,
  })).toThrow(WorkspaceConfigurationError);
});

test('administrator mutation and audit endpoints keep grants server-owned', async () => {
  const { apis, fetchImplementation } = setup();
  const account = { id: 'admin/one', displayName: 'Reviewer', email: 'reviewer@example.test', role: 'admin', permissions: ['users.view'] };
  fetchImplementation.mockResolvedValueOnce(response(account)).mockResolvedValueOnce(response([]));
  await apis.administratorApis.superadmin.updateAdministratorPermissions('admin/one', ['users.view']);
  await apis.administratorApis.superadmin.getAuditLog();
  expect(fetchImplementation.mock.calls[0]).toEqual([
    'https://api.example.test/api/v1/administration/administrators/admin%2Fone/permissions',
    expect.objectContaining({ method: 'PATCH', body: JSON.stringify({ permissions: ['users.view'] }) }),
  ]);
  expect(fetchImplementation.mock.calls[1][0]).toBe('https://api.example.test/api/v1/administration/audit-logs?scope=administrators');
});

test('HTTP mode renders server actor and capabilities without fictional role switching', async () => {
  const { apis, fetchImplementation } = setup();
  const dashboard = await createDemoWorkspaceApis().dashboardApi.readDashboard({ role: 'admin', section: 'overview' });
  const account = { id: 'real-admin', displayName: 'Server reviewer', email: 'reviewer@example.test', role: 'admin', permissions: ['audit.view'] };
  fetchImplementation.mockImplementation(async url => {
    const path = String(url);
    if (path.includes('/dashboard')) {
      return response({ ...dashboard, dataMode: 'live' });
    }
    if (path.endsWith('/access')) {
      return response({ actor: account, canManageAdministrators: false, grantablePermissions: [] });
    }
    return response([]);
  });
  const renderer = await renderWithKobbiProviders(<AdministrationScreen role="superadmin" />, { workspaceApis: apis });
  expect(hasText(renderer, 'Current actor: Server reviewer · admin')).toBe(true);
  expect(hasText(renderer, 'Demo data')).toBe(false);
  expect(hasText(renderer, 'Preview demo')).toBe(false);
  expect(hasText(renderer, 'Create administrator')).toBe(false);
  await unmountRenderer(renderer);
});

test('authenticated event transport is injectable and unsubscribe is preserved without fake delivery', () => {
  let receive: ((event: CommunicationEvent) => void) | undefined;
  const unsubscribe = jest.fn();
  const apis = createHttpWorkspaceApis({
    apiOrigin: 'https://api.example.test', getAccessToken: async () => 'test-access-token',
    authenticatedEvents: { subscribe: listener => { receive = listener; return unsubscribe; } },
  });
  const listener = jest.fn();
  const stop = apis.communicationApis.buyer.subscribe?.(listener);
  expect(stop).toBeDefined();
  expect(listener).not.toHaveBeenCalled();
  receive?.({ type: 'message.created', conversationId: message.conversationId, message });
  expect(listener).toHaveBeenCalledTimes(1);
  stop?.();
  expect(unsubscribe).toHaveBeenCalledTimes(1);
  expect(() => createHttpWorkspaceApis({ apiOrigin: 'http://api.example.test', getAccessToken: async () => null })).toThrow('HTTPS');
});

test('HTTP adapters without an event transport do not advertise live subscriptions', () => {
  expect(setup().apis.communicationApis.buyer.subscribe).toBeUndefined();
});
