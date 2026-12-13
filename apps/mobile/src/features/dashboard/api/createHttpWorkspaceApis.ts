import { administratorEndpoints, communicationEndpoints, dashboardEndpoint } from '@kobbi/api-contracts';
import type { AdministratorManagementApi, CommunicationApi, CommunicationEvent, DashboardApi } from '@kobbi/api-contracts';
import type { WorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { createWorkspaceHttpClient, type WorkspaceHttpConfiguration } from './workspaceHttpClient';
import {
  arrayOf, isActivity, isAdministrationAccess, isAdministrator, isChatMessage, isConversation, isDashboard,
} from './workspaceResponseValidation';

export type AuthenticatedCommunicationTransport = {
  subscribe: (listener: (event: CommunicationEvent) => void) => () => void;
};

export type HttpWorkspaceConfiguration = WorkspaceHttpConfiguration & {
  authenticatedEvents?: AuthenticatedCommunicationTransport;
};

export function createHttpWorkspaceApis(configuration: HttpWorkspaceConfiguration): WorkspaceApis {
  const request = createWorkspaceHttpClient(configuration);
  const authenticatedEvents = configuration.authenticatedEvents;
  const dashboardApi: DashboardApi = {
    readDashboard: query => request(dashboardEndpoint(query), isDashboard),
  };
  const communicationApi: CommunicationApi = {
    listConversations: () => request(communicationEndpoints.conversations, arrayOf(isConversation)),
    startStoreConversation: ({ storeSlug }) => request(communicationEndpoints.storeConversation(storeSlug), isConversation, 'POST'),
    listMessages: conversationId => request(communicationEndpoints.messages(conversationId), arrayOf(isChatMessage)),
    sendMessage: ({ conversationId, body, clientMessageId }) => request(
      communicationEndpoints.messages(conversationId), isChatMessage, 'POST', { conversationId, body, clientMessageId },
    ),
    getActivity: () => request(communicationEndpoints.activity, arrayOf(isActivity)),
    ...(authenticatedEvents ? { subscribe: (listener: (event: CommunicationEvent) => void) => authenticatedEvents.subscribe(event => {
      if (event && event.type === 'message.created' && typeof event.conversationId === 'string' &&
        isChatMessage(event.message) && event.message.conversationId === event.conversationId) {
        listener(event);
      }
    }) } : {}),
  };
  const administratorApi: AdministratorManagementApi = {
    getAccess: () => request(administratorEndpoints.access, isAdministrationAccess),
    listAdministrators: () => request(administratorEndpoints.accounts, arrayOf(isAdministrator)),
    createAdministrator: ({ displayName, email, permissions }) => request(
      administratorEndpoints.accounts, isAdministrator, 'POST', { displayName, email, permissions },
    ),
    updateAdministratorPermissions: (identifier, permissions) => request(
      administratorEndpoints.permissions(identifier), isAdministrator, 'PATCH', { permissions },
    ),
    getAuditLog: () => request(administratorEndpoints.audit, arrayOf(isActivity)),
  };
  return {
    mode: 'http',
    dashboardApi,
    administrationDashboardApis: { admin: dashboardApi, superadmin: dashboardApi },
    communicationApis: { buyer: communicationApi, store: communicationApi, admin: communicationApi, superadmin: communicationApi },
    administratorApis: { admin: administratorApi, superadmin: administratorApi },
  };
}
