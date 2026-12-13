import type { CommunicationActor, CommunicationEvent, RealtimeCommunicationApi, SendChatMessageRequest } from '@kobbi/api-contracts';
import { createCommunicationSeed, demoCommunicationActors } from './communicationSeed';
import { copyChatMessage, copyCommunicationActor, copyConversation, copyPublicCommunicationActor } from './communicationCopies';
import { findMockStoreCommunicationActor } from './storeCommunicationActor';
import { findMockStore } from './storeQueries';

export class CommunicationAccessError extends Error {
  constructor(public readonly status: 403 | 404 | 409 | 422, message: string) {
    super(message);
    this.name = 'CommunicationAccessError';
  }
}

export function createMockCommunicationWorkspace() {
  const state = createCommunicationSeed();
  const listeners = new Set<(event: CommunicationEvent) => void>();
  const sentRequests = new Map<string, { body: string; messageId: string }>();
  let nextIdentifier = 100;

  function forActor(actor: CommunicationActor): RealtimeCommunicationApi {
    const currentActor = copyCommunicationActor(actor);

    function findConversation(conversationId: string) {
      const conversation = state.conversations.find(item => item.id === conversationId && item.participants.some(participant => participant.id === currentActor.id));
      if (!conversation) {
        throw new CommunicationAccessError(404, 'Conversation not found.');
      }
      return conversation;
    }

    function canReply() {
      return currentActor.role !== 'admin' || currentActor.permissions?.includes('support.reply') === true;
    }

    async function sendMessage(request: SendChatMessageRequest) {
      const conversation = findConversation(request.conversationId);
      if (!canReply()) {
        throw new CommunicationAccessError(403, 'You do not have permission to reply.');
      }
      const body = request.body.trim();
      if (!body || body.length > 4000 || !request.clientMessageId.trim()) {
        throw new CommunicationAccessError(422, 'Enter a message of 1 to 4000 characters and a send identifier.');
      }
      const requestKey = JSON.stringify([currentActor.id, conversation.id, request.clientMessageId]);
      const previousRequest = sentRequests.get(requestKey);
      if (previousRequest) {
        if (previousRequest.body !== body) {
          throw new CommunicationAccessError(409, 'This send identifier was already used for another message.');
        }
        const previousMessage = state.messages.find(message => message.id === previousRequest.messageId);
        if (!previousMessage) {
          throw new Error('The persisted demo message is missing.');
        }
        return copyChatMessage(previousMessage);
      }
      const sequence = Math.max(0, ...state.messages.filter(message => message.conversationId === conversation.id).map(message => message.sequence)) + 1;
      const message = {
        id: `demo-message-${nextIdentifier++}`,
        conversationId: conversation.id,
        sequence,
        body,
        sender: copyPublicCommunicationActor(currentActor),
        sentAt: new Date().toISOString(),
        delivery: 'sent' as const,
      };
      state.messages.push(message);
      conversation.lastMessageAt = message.sentAt;
      sentRequests.set(requestKey, { body, messageId: message.id });
      state.activity.push({
        id: `demo-activity-${nextIdentifier++}`,
        actorId: currentActor.id,
        actorName: currentActor.displayName,
        action: 'conversation.message_sent',
        subject: conversation.title,
        occurredAt: message.sentAt,
        outcome: 'success',
      });
      listeners.forEach(listener => listener({ type: 'message.created', conversationId: conversation.id, message: copyChatMessage(message) }));
      return copyChatMessage(message);
    }

    return {
      listConversations: async () => state.conversations.filter(conversation => conversation.participants.some(participant => participant.id === currentActor.id)).map(conversation => copyConversation({ ...conversation, canReply: canReply() })),
      startStoreConversation: async ({ storeSlug }) => {
        const store = findMockStore(storeSlug);
        const recipient = findMockStoreCommunicationActor(storeSlug);
        if (!store || !recipient) {
          throw new CommunicationAccessError(404, 'Store not found.');
        }
        if (currentActor.storeSlug === storeSlug) {
          throw new CommunicationAccessError(403, 'You cannot start a customer conversation with your own store.');
        }
        const existing = state.conversations.find(conversation => conversation.kind === 'store_customer' && conversation.storeSlug === storeSlug &&
          conversation.participants.some(participant => participant.id === currentActor.id));
        if (existing) {
          return copyConversation({ ...existing, canReply: canReply() });
        }
        const conversation = {
          id: `demo-conversation-${nextIdentifier++}`,
          kind: 'store_customer' as const,
          title: `Message ${store.name}`,
          storeSlug,
          participants: [copyPublicCommunicationActor(currentActor), copyPublicCommunicationActor(recipient)],
          unreadCount: 0,
          lastMessageAt: new Date().toISOString(),
          canReply: canReply(),
        };
        state.conversations.push(conversation);
        state.activity.push({
          id: `demo-activity-${nextIdentifier++}`, actorId: currentActor.id, actorName: currentActor.displayName,
          action: 'conversation.started', subject: store.name, occurredAt: conversation.lastMessageAt, outcome: 'success',
        });
        return copyConversation(conversation);
      },
      listMessages: async conversationId => {
        findConversation(conversationId);
        return state.messages.filter(message => message.conversationId === conversationId).sort((left, right) => left.sequence - right.sequence).map(copyChatMessage);
      },
      sendMessage,
      getActivity: async () => {
        const canViewAudit = currentActor.role === 'superadmin' || (currentActor.role === 'admin' && currentActor.permissions?.includes('audit.view') === true);
        return state.activity.filter(event => canViewAudit || event.actorId === currentActor.id).slice().reverse().map(event => ({ ...event }));
      },
      subscribe: listener => {
        const scopedListener = (event: CommunicationEvent) => {
          const conversation = state.conversations.find(item => item.id === event.conversationId);
          if (conversation?.participants.some(participant => participant.id === currentActor.id)) {
            listener(event);
          }
        };
        listeners.add(scopedListener);
        return () => { listeners.delete(scopedListener); };
      },
    };
  }

  return { forActor };
}

const sharedDemoWorkspace = createMockCommunicationWorkspace();

export function createMockCommunicationApi(actor: CommunicationActor = demoCommunicationActors.buyer): RealtimeCommunicationApi {
  return sharedDemoWorkspace.forActor(actor);
}
