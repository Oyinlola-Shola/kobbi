import type { ViewStyle } from 'react-native';

export const spacing = {
  extraSmall: 4,
  small: 8,
  medium: 12,
  large: 16,
  extraLarge: 24,
  huge: 32,
  screenEdge: 20,
} as const;

export const radii = {
  small: 14,
  medium: 20,
  image: 22,
  card: 28,
  large: 32,
  pill: 999,
} as const;

export const typography = {
  display: { fontSize: 34, fontWeight: '800', letterSpacing: -1 },
  title: { fontSize: 26, fontWeight: '800', letterSpacing: -0.6 },
  sectionTitle: { fontSize: 20, fontWeight: '700', letterSpacing: -0.3 },
  bodyStrong: { fontSize: 15, fontWeight: '600' },
  body: { fontSize: 15, fontWeight: '400' },
  caption: { fontSize: 13, fontWeight: '500' },
  tiny: { fontSize: 11, fontWeight: '600' },
} as const;

export const minimumTouchTarget = 44;

export function softShadow(shadowColor: string, depth: 'low' | 'medium' = 'low'): ViewStyle {
  const isMedium = depth === 'medium';
  return {
    shadowColor,
    shadowOpacity: isMedium ? 0.12 : 0.07,
    shadowRadius: isMedium ? 24 : 16,
    shadowOffset: { width: 0, height: isMedium ? 12 : 6 },
    elevation: isMedium ? 6 : 2,
  };
}

export const springConfiguration = { friction: 7, tension: 70, useNativeDriver: true } as const;
