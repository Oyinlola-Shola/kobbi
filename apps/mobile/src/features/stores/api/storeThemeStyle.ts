import type { StoreAppearance, StoreSummary } from '@kobbi/api-contracts';
import { storeThemeTemplates, type StoreThemeTemplate } from '@kobbi/mock-catalog';
import { Platform, type TextStyle } from 'react-native';
import type { ProductCardTheme } from '../../../components/products/productCardTheme';
import { readableTextColor, tintWithWhite } from '../../../utils/colorContrast';

export type StoreThemeStyle = {
  template: StoreThemeTemplate;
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

function resolvePageColor(template: StoreThemeTemplate, store: StoreSummary, appearance: StoreAppearance): string {
  if (template.usesStoreTint) {
    return store.pageColor;
  }
  return template.key === 'playful' ? tintWithWhite(appearance.accentColor, 0.12) : template.colors.page;
}

export function buildStoreThemeStyle(store: StoreSummary, appearance: StoreAppearance): StoreThemeStyle {
  const template = resolveStoreThemeTemplate(appearance);
  const surfaceColor = template.colors.surface;
  const borderColor = template.usesStoreTint ? store.glassColor : template.colors.border;
  return {
    template,
    pageColor: resolvePageColor(template, store, appearance),
    surfaceColor,
    textColor: template.colors.text,
    mutedTextColor: template.colors.mutedText,
    borderColor,
    chipColor: template.usesStoreTint ? store.glassColor : template.colors.chip,
    accentColor: appearance.accentColor,
    accentContrastColor: readableTextColor(appearance.accentColor),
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
      surfaceColor: template.productCardStyle === 'borderless' ? 'transparent' : surfaceColor,
      mediaColor: template.key === 'bold' ? '#f1f1f1' : template.key === 'editorial' ? '#efe7da' : '#f4f4f2',
      textColor: template.colors.text,
      mutedTextColor: template.colors.mutedText,
      borderColor,
    },
  };
}
