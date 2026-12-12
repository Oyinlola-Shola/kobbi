export type IconProperties = { color: string; size?: number };

export const defaultIconSize = 24;

export function strokeWidthForSize(size: number): number {
  return Math.max(1.6, Math.round(size / 11));
}
