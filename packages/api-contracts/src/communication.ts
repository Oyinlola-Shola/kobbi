import type { AdministrationPermission } from './administration';

export type CommunicationRole = 'buyer' | 'store_member' | 'admin' | 'superadmin';

export type CommunicationActor = {
  id: string;
  displayName: string;
  role: CommunicationRole;
  storeSlug?: string;
  permissions?: AdministrationPermission[];
};

export type ConversationSummary = {
  id: string;
  kind: 'store_customer' | 'platform_support';
  title: string;
  participants: CommunicationActor[];
  storeSlug?: string;
  unreadCount: number;
  lastMessageAt: string;
  canReply: boolean;
};

export type ChatMessage = {
  id: string;
  conversationId: string;
  sequence: number;
  body: string;
  sender: CommunicationActor;
  sentAt: string;
  delivery: 'sent' | 'delivered' | 'read';
  clientMessageId?: string;
};

export type SendChatMessageRequest = {
  conversationId: string;
  body: string;
  clientMessageId: string;
};

export type StartStoreConversationRequest = {
  storeSlug: string;
};

export type ActivityEvent = {
  id: string;
  actorId: string;
  actorName: string;
  action: string;
  subject: string;
  occurredAt: string;
  outcome: 'success' | 'denied';
};

export type CommunicationEvent = {
  type: 'message.created';
  conversationId: string;
  message: ChatMessage;
};

export interface CommunicationApi {
  listConversations(): Promise<ConversationSummary[]>;
  startStoreConversation(request: StartStoreConversationRequest): Promise<ConversationSummary>;
  listMessages(conversationId: string): Promise<ChatMessage[]>;
  sendMessage(request: SendChatMessageRequest): Promise<ChatMessage>;
  getActivity(): Promise<ActivityEvent[]>;
  subscribe?: (listener: (event: CommunicationEvent) => void) => () => void;
}

export type RealtimeCommunicationApi = CommunicationApi & {
  subscribe: NonNullable<CommunicationApi['subscribe']>;
};

export const communicationEndpoints = {
  conversations: '/conversations',
  storeConversation: (storeSlug: string) => `/stores/${encodeURIComponent(storeSlug)}/conversations`,
  messages: (conversationId: string) => `/conversations/${encodeURIComponent(conversationId)}/messages`,
  activity: '/users/me/activity',
} as const;

export type ConversationMessageAvailable = {
  conversationId: string;
  messageId: string;
  sequence: number;
};

export const conversationBroadcastAuthorizationEndpoint = '/broadcasting/auth';
