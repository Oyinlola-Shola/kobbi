import { radii } from '../../styles/designTokens';
import type { KobbiColorPalette } from '../../styles/colorPalettes';

export type ProductCardTheme = {
  cardStyle: 'framed' | 'borderless' | 'tile';
  imageRadius: number;
  cardRadius: number;
  surfaceColor: string;
  mediaColor: string;
  textColor: string;
  mutedTextColor: string;
  borderColor: string;
};

export function buildDefaultProductCardTheme(colors: KobbiColorPalette): ProductCardTheme {
  return {
    cardStyle: 'borderless',
    imageRadius: radii.image,
    cardRadius: radii.card,
    surfaceColor: 'transparent',
    mediaColor: colors.mediaWell,
    textColor: colors.text,
    mutedTextColor: colors.mutedText,
    borderColor: colors.border,
  };
}
