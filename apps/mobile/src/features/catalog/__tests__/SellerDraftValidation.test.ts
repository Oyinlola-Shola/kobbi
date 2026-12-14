import { emptySellerDraftFields, fieldsForDraft, validateSellerDraft } from '../validation';

const valid = { name: ' Wrap ', description: ' Cotton ', price: '123.45', quantity: '3', photoUrls: 'https://example.test/a.jpg\nhttp://example.test/b.jpg' };

test('converts money without floating point arithmetic and normalizes fields', () => {
  expect(validateSellerDraft(valid)).toEqual({ errors: null, input: {
    name: 'Wrap', description: 'Cotton', price: { amountMinor: 12345, currency: 'NGN' },
    quantity: 3, photoUrls: ['https://example.test/a.jpg', 'http://example.test/b.jpg'],
  } });
});

test.each([
  ['0', 0], ['1.2', 120], ['90071992547409.91', Number.MAX_SAFE_INTEGER],
])('accepts safe amount %s', (price, expected) => {
  expect(validateSellerDraft({ ...valid, price }).input?.price.amountMinor).toBe(expected);
});

test.each(['-1', '1.001', '1e2', '90071992547409.92', '900719925474099100000', ''])('rejects unsafe or invalid amount %s', price => {
  expect(validateSellerDraft({ ...valid, price }).errors?.price).toBeTruthy();
});

test('validates required fields, integer quantity, and every photo URL', () => {
  const result = validateSellerDraft({ ...emptySellerDraftFields, quantity: '-1', photoUrls: 'https://example.test/a\njavascript:bad' });
  expect(result.errors).toEqual(expect.objectContaining({
    name: expect.any(String), description: expect.any(String), price: expect.any(String),
    quantity: expect.any(String), photoUrls: expect.any(String),
  }));
  expect(validateSellerDraft({ ...valid, quantity: '9007199254740992' }).errors?.quantity).toBeTruthy();
  expect(validateSellerDraft({ ...valid, photoUrls: 'https://user:pass@example.test/a' }).errors?.photoUrls).toBeTruthy();
  for (const photoUrls of ['https://', 'https://example.test:bad/a', 'https://example..test/a', 'https://example.test/a b']) {
    expect(validateSellerDraft({ ...valid, photoUrls }).errors?.photoUrls).toBeTruthy();
  }
});

test('round-trips the maximum safe price in edit mode', () => {
  const fields = fieldsForDraft({ id: '1', storeSlug: 'store', status: 'draft', name: 'A', description: 'B',
    price: { amountMinor: Number.MAX_SAFE_INTEGER, currency: 'NGN' }, quantity: 0, photoUrls: [] });
  expect(fields.price).toBe('90071992547409.91');
  expect(validateSellerDraft(fields).input?.price.amountMinor).toBe(Number.MAX_SAFE_INTEGER);
});
