import { formatCompactCount } from '../formatCompactCount';
import { formatMinorCurrencyAmount } from '../formatMinorCurrencyAmount';
import { readHttpStatusCode } from '../readHttpStatusCode';

test('formats minor currency amounts for display', () => {
  expect(formatMinorCurrencyAmount({ amountMinor: 1250050, currency: 'NGN' })).toMatch(/12,500\.50/);
});

test('formats compact counts', () => {
  expect(formatCompactCount(24400)).toBe('24.4k');
});

test('reads HTTP status codes from request errors', () => {
  expect(readHttpStatusCode(Object.assign(new Error('Forbidden'), { httpStatusCode: 403 }))).toBe(403);
  expect(readHttpStatusCode(new Error('Network request failed'))).toBeNull();
});
