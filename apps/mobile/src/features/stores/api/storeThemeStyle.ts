import type { StoreAppearance } from '@kobbi/api-contracts';
import { mixHexColors, resolveStoreThemeColors, storeThemeTemplates, type StoreThemeTemplate } from '@kobbi/mock-catalog';
import { Platform, type TextStyle } from 'react-native';
import type { ProductCardTheme } from '../../../components/products/productCardTheme';

export type StoreThemeStyle = {
  template: StoreThemeTemplate;
  isDark: boolean;
  pageColor: string;
  surfaceColor: string;
  textColor: string;
  mutedTextColor: string;
  borderColor: string;
  chipColor: string;
  accentColor: string;
  accentContrastColor: string;
  headingTextStyle: TextStyle;
  productCardTheme: ProductCardTheme;
};

const headingFamilies: Record<StoreThemeTemplate['typography']['headingFamily'], string | undefined> = {
  sans: undefined,
  serif: Platform.select({ ios: 'Georgia', default: 'serif' }),
  rounded: Platform.select({ ios: 'Arial Rounded MT Bold', default: 'sans-serif-medium' }),
};

export function resolveStoreThemeTemplate(appearance: StoreAppearance): StoreThemeTemplate {
  return storeThemeTemplates[appearance.themeTemplate] ?? storeThemeTemplates.classic;
}

export function buildStoreThemeStyle(appearance: StoreAppearance): StoreThemeStyle {
  const template = resolveStoreThemeTemplate(appearance);
  const colors = resolveStoreThemeColors(appearance);
  return {
    template,
    isDark: colors.isDark,
    pageColor: colors.page,
    surfaceColor: colors.surface,
    textColor: colors.text,
    mutedTextColor: colors.mutedText,
    borderColor: colors.border,
    chipColor: colors.chip,
    accentColor: colors.accent,
    accentContrastColor: colors.accentContrast,
    headingTextStyle: {
      fontFamily: headingFamilies[template.typography.headingFamily],
      fontWeight: String(template.typography.headingWeight) as TextStyle['fontWeight'],
      textTransform: template.typography.isUppercase ? 'uppercase' : 'none',
      letterSpacing: template.typography.headingLetterSpacing,
    },
    productCardTheme: {
      cardStyle: template.productCardStyle,
      imageRadius: template.radii.image,
      cardRadius: template.radii.card,
      surfaceColor: template.productCardStyle === 'borderless' ? 'transparent' : colors.surface,
      mediaColor: colors.isDark ? '#f1f1f1' : mixHexColors(colors.accent, '#f4f4f2', 0.06),
      textColor: colors.text,
      mutedTextColor: colors.mutedText,
      borderColor: colors.border,
    },
  };
}
