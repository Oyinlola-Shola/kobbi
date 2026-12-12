const compactCountFormatter = new Intl.NumberFormat('en', { notation: 'compact', maximumFractionDigits: 1 });

export function formatCompactCount(count: number): string {
  return compactCountFormatter.format(count).toLowerCase();
}
