import type { ChatMessage, CommunicationActor, ConversationSummary } from '@kobbi/api-contracts';

export function copyCommunicationActor(actor: CommunicationActor): CommunicationActor {
  return actor.permissions ? { ...actor, permissions: [...actor.permissions] } : { ...actor };
}

export function copyPublicCommunicationActor(actor: CommunicationActor): CommunicationActor {
  return { id: actor.id, displayName: actor.displayName, role: actor.role, ...(actor.storeSlug !== undefined ? { storeSlug: actor.storeSlug } : {}) };
}

export function copyChatMessage(message: ChatMessage): ChatMessage {
  return { ...message, sender: copyPublicCommunicationActor(message.sender) };
}

export function copyConversation(conversation: ConversationSummary): ConversationSummary {
  return { ...conversation, participants: conversation.participants.map(copyPublicCommunicationActor) };
}
