import { createMockSellerProductsApi } from '@kobbi/mock-catalog';
import type { SellerProductDraftInput } from '@kobbi/api-contracts';

const input: SellerProductDraftInput = {
  name: 'Scarf', description: 'Cotton', price: { amountMinor: 12550, currency: 'NGN' }, quantity: 2, photoUrls: ['https://example.test/photo'],
};

test('creates and edits drafts in the correct store without leaking mutable state', async () => {
  let owned = ['adire-atelier', 'glow-lagos'];
  const api = createMockSellerProductsApi(() => owned);
  const created = await api.createDraft('adire-atelier', input);
  input.photoUrls.push('https://example.test/other');
  created.price.amountMinor = 1;
  expect(await api.listDrafts('adire-atelier')).toEqual([expect.objectContaining({ price: { amountMinor: 12550, currency: 'NGN' }, photoUrls: ['https://example.test/photo'], status: 'draft' })]);
  expect(await api.listDrafts('glow-lagos')).toEqual([]);
  await expect(api.updateDraft('glow-lagos', created.id, input)).rejects.toMatchObject({ httpStatusCode: 404 });
  expect((await api.updateDraft('adire-atelier', created.id, { ...input, name: 'Updated' })).name).toBe('Updated');
  owned = ['glow-lagos'];
  await expect(api.listDrafts('adire-atelier')).rejects.toMatchObject({ httpStatusCode: 403 });
  await expect(api.createDraft('unknown', input)).rejects.toMatchObject({ httpStatusCode: 403 });
});
