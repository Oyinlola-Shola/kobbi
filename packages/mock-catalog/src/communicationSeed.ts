import { administrationPermissions } from '@kobbi/api-contracts';
import type { ActivityEvent, ChatMessage, CommunicationActor, ConversationSummary } from '@kobbi/api-contracts';
import { copyChatMessage, copyConversation } from './communicationCopies';

export const demoCommunicationActors: Record<'buyer' | 'seller' | 'admin' | 'superadmin', CommunicationActor> = {
  buyer: { id: 'demo-buyer', displayName: 'Amara Bello', role: 'buyer' },
  seller: { id: 'demo-seller', displayName: 'Tunde Akin', role: 'store_member', storeSlug: 'adire-atelier' },
  admin: { id: 'demo-admin', displayName: 'Tomi Adewale', role: 'admin', permissions: ['support.reply', 'users.view', 'stores.view', 'audit.view'] },
  superadmin: { id: 'demo-superadmin', displayName: 'Nneka Obi', role: 'superadmin', permissions: [...administrationPermissions] },
};

export function createCommunicationSeed() {
  const { buyer, seller, admin, superadmin } = demoCommunicationActors;
  const timestamp = '2026-12-13T10:00:00.000Z';
  const conversations: ConversationSummary[] = [
    { id: 'demo-store-chat', kind: 'store_customer', title: 'ADIRE ATELIER order question', storeSlug: 'adire-atelier', participants: [buyer, seller], unreadCount: 0, lastMessageAt: timestamp, canReply: true },
    { id: 'demo-buyer-support', kind: 'platform_support', title: 'Buyer support: delivery update', participants: [buyer, admin, superadmin], unreadCount: 0, lastMessageAt: timestamp, canReply: true },
    { id: 'demo-store-support', kind: 'platform_support', title: 'Store support: verification', storeSlug: 'adire-atelier', participants: [seller, admin, superadmin], unreadCount: 0, lastMessageAt: timestamp, canReply: true },
  ];
  const messages: ChatMessage[] = [
    { id: 'demo-message-1', conversationId: 'demo-store-chat', sequence: 1, body: 'Can you help me check the delivery options for this order?', sender: buyer, sentAt: timestamp, delivery: 'sent' },
    { id: 'demo-message-2', conversationId: 'demo-store-chat', sequence: 2, body: 'Yes. I can help with the store delivery details here.', sender: seller, sentAt: timestamp, delivery: 'sent' },
    { id: 'demo-message-3', conversationId: 'demo-buyer-support', sequence: 1, body: 'I need help understanding the tracking status.', sender: buyer, sentAt: timestamp, delivery: 'sent' },
    { id: 'demo-message-4', conversationId: 'demo-buyer-support', sequence: 2, body: 'I am Tomi from support. Please keep the discussion in this thread so we have its history.', sender: admin, sentAt: timestamp, delivery: 'sent' },
    { id: 'demo-message-5', conversationId: 'demo-store-support', sequence: 1, body: 'Where can I see the documents needed for verification?', sender: seller, sentAt: timestamp, delivery: 'sent' },
    { id: 'demo-message-6', conversationId: 'demo-store-support', sequence: 2, body: 'I am Nneka. We will record the review and the replying team member here.', sender: superadmin, sentAt: timestamp, delivery: 'sent' },
  ];
  const activity: ActivityEvent[] = [
    { id: 'demo-activity-1', actorId: buyer.id, actorName: buyer.displayName, action: 'account.signed_in', subject: 'Demo account session', occurredAt: timestamp, outcome: 'success' },
    { id: 'demo-activity-2', actorId: seller.id, actorName: seller.displayName, action: 'store.appearance_updated', subject: 'ADIRE ATELIER demo appearance', occurredAt: timestamp, outcome: 'success' },
    { id: 'demo-activity-3', actorId: admin.id, actorName: admin.displayName, action: 'support.replied', subject: 'Buyer support: delivery update', occurredAt: timestamp, outcome: 'success' },
  ];
  return { conversations: conversations.map(copyConversation), messages: messages.map(copyChatMessage), activity };
}
