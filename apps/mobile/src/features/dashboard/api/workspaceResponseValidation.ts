import { administrationPermissions } from '@kobbi/api-contracts';
import type {
  ActivityEvent, AdministrationAccess, AdministratorAccount, ChatMessage, ConversationSummary, DashboardReadModel,
} from '@kobbi/api-contracts';

function record(value: unknown): value is Record<string, unknown> {
  return value !== null && typeof value === 'object' && !Array.isArray(value);
}

function strings(value: Record<string, unknown>, keys: string[]) {
  return keys.every(key => typeof value[key] === 'string');
}

function timestamp(value: unknown) {
  return typeof value === 'string' && Number.isFinite(Date.parse(value));
}

function permissions(value: unknown) {
  return Array.isArray(value) && value.every(item => administrationPermissions.includes(item));
}

function actor(value: unknown) {
  return record(value) && strings(value, ['id', 'displayName']) &&
    ['buyer', 'store_member', 'admin', 'superadmin'].includes(String(value.role));
}

export function isConversation(value: unknown): value is ConversationSummary {
  return record(value) && strings(value, ['id', 'title']) &&
    ['store_customer', 'platform_support'].includes(String(value.kind)) &&
    Array.isArray(value.participants) && value.participants.every(actor) &&
    typeof value.canReply === 'boolean' && Number.isSafeInteger(value.unreadCount) && timestamp(value.lastMessageAt);
}

export function isChatMessage(value: unknown): value is ChatMessage {
  return record(value) && strings(value, ['id', 'conversationId', 'body']) && actor(value.sender) &&
    Number.isSafeInteger(value.sequence) && value.delivery === 'sent' && timestamp(value.sentAt);
}

export function isActivity(value: unknown): value is ActivityEvent {
  return record(value) && strings(value, ['id', 'actorId', 'actorName', 'action', 'subject']) &&
    timestamp(value.occurredAt) && ['success', 'denied'].includes(String(value.outcome));
}

export function isAdministrator(value: unknown): value is AdministratorAccount {
  return record(value) && strings(value, ['id', 'displayName', 'email']) &&
    ['admin', 'superadmin'].includes(String(value.role)) && permissions(value.permissions);
}

export function isAdministrationAccess(value: unknown): value is AdministrationAccess {
  return record(value) && isAdministrator(value.actor) &&
    typeof value.canManageAdministrators === 'boolean' && permissions(value.grantablePermissions);
}

function money(value: unknown) {
  return record(value) && Number.isSafeInteger(value.amountMinor) && typeof value.currency === 'string';
}

function orderItem(value: unknown) {
  return record(value) && strings(value, ['productId', 'storeSlug', 'productSlug', 'title']) &&
    typeof value.quantity === 'number' && Number.isSafeInteger(value.quantity) && value.quantity > 0 &&
    money(value.unitPrice);
}

export function isDashboard(value: unknown): value is DashboardReadModel {
  if (!record(value) || !strings(value, ['section', 'heading', 'description']) ||
    !['buyer', 'store', 'admin'].includes(String(value.role)) || !['demo', 'live'].includes(String(value.dataMode))) {
    return false;
  }
  return Array.isArray(value.metrics) && value.metrics.every(metric => (
    record(metric) && strings(metric, ['label', 'description']) && record(metric.value) &&
    (metric.value.kind === 'count' ? Number.isSafeInteger(metric.value.count) : metric.value.kind === 'money' && money(metric.value.amount))
  )) && Array.isArray(value.entries) && value.entries.every(entry => (
    record(entry) && strings(entry, ['id', 'reference', 'title', 'subtitle', 'status', 'statusLabel', 'detail']) &&
    timestamp(entry.updatedAt) && (entry.amount === null || money(entry.amount)) &&
    (entry.orderItems === undefined || (Array.isArray(entry.orderItems) && entry.orderItems.every(orderItem)))
  )) && Array.isArray(value.capabilities) && value.capabilities.every(capability => (
    record(capability) && strings(capability, ['section', 'label']) && typeof capability.enabled === 'boolean'
  ));
}

export function arrayOf<Data>(validate: (value: unknown) => value is Data) {
  return (value: unknown): value is Data[] => Array.isArray(value) && value.every(validate);
}
