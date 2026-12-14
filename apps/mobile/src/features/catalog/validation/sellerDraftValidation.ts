import type { SellerProductDraft, SellerProductDraftInput } from '@kobbi/api-contracts';
import type { SellerDraftFieldErrors, SellerDraftFields } from '../types';

export { emptySellerDraftFields } from '../constants';

export function fieldsForDraft(draft: SellerProductDraft): SellerDraftFields {
  const amount = draft.price.amountMinor;
  return {
    name: draft.name, description: draft.description,
    price: `${Math.floor(amount / 100)}.${String(amount % 100).padStart(2, '0')}`,
    quantity: String(draft.quantity), photoUrls: draft.photoUrls.join('\n'),
  };
}

function parsePrice(value: string): number | null {
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(value.trim());
  if (!match) return null;
  const whole = Number(match[1]);
  const fractional = Number((match[2] ?? '').padEnd(2, '0'));
  if (!Number.isSafeInteger(whole) || whole > Math.floor((Number.MAX_SAFE_INTEGER - fractional) / 100)) return null;
  return whole * 100 + fractional;
}

function isPhotoUrl(value: string): boolean {
  const match = /^https?:\/\/([^/?#\s]+)(?:[/?#]\S*)?$/i.exec(value);
  if (!match) return false;
  const authority = /^([a-z0-9.-]+)(?::(\d{1,5}))?$/i.exec(match[1]);
  if (!authority || (authority[2] && Number(authority[2]) > 65535)) return false;
  return authority[1].split('.').every(label => /^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i.test(label));
}

export function validateSellerDraft(fields: SellerDraftFields):
  { input: SellerProductDraftInput; errors: null } | { input: null; errors: SellerDraftFieldErrors } {
  const errors: SellerDraftFieldErrors = {};
  const name = fields.name.trim();
  const description = fields.description.trim();
  const amountMinor = parsePrice(fields.price);
  const quantityText = fields.quantity.trim();
  const quantity = Number(quantityText);
  const photoUrls = fields.photoUrls.split('\n').map(url => url.trim()).filter(Boolean);
  if (!name) errors.name = 'Enter a product name.';
  if (!description) errors.description = 'Enter a description.';
  if (amountMinor === null) errors.price = 'Enter a valid price with at most two decimal places.';
  if (!/^\d+$/.test(quantityText) || !Number.isSafeInteger(quantity)) errors.quantity = 'Enter a whole number for quantity.';
  if (photoUrls.some(url => !isPhotoUrl(url))) errors.photoUrls = 'Enter a valid HTTP or HTTPS photo URL on each line.';
  if (Object.keys(errors).length || amountMinor === null) return { input: null, errors };
  return { input: { name, description, price: { amountMinor, currency: 'NGN' }, quantity, photoUrls }, errors: null };
}
