import { readableTextColor, tintWithWhite } from '../colorContrast';
import { formatCompactCount } from '../formatCompactCount';
import { formatMinorCurrencyAmount } from '../formatMinorCurrencyAmount';

test('formats minor currency amounts for display', () => {
  expect(formatMinorCurrencyAmount({ amountMinor: 1250050, currency: 'NGN' })).toMatch(/12,500\.50/);
});

test('formats compact counts', () => {
  expect(formatCompactCount(24400)).toBe('24.4k');
});

test('picks readable text and tints colours', () => {
  expect(readableTextColor('#0b8a6b')).toBe('#ffffff');
  expect(readableTextColor('#fdf4f7')).toBe('#000000');
  expect(tintWithWhite('#000000', 0.5)).toBe('#808080');
});
