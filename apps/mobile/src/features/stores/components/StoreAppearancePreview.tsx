import type { ProductSummary, StoreAppearance, StoreProfile } from '@kobbi/api-contracts';
import { StyleSheet, Text, View } from 'react-native';
import { ProductGrid } from '../../../components/products/ProductGrid';
import { radii, softShadow, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { buildStoreThemeStyle } from '../api/storeThemeStyle';
import { StoreBanner } from './StoreBanner';

type StoreAppearancePreviewProperties = { store: StoreProfile; appearance: StoreAppearance; products: ProductSummary[] };

export function StoreAppearancePreview({ store, appearance, products }: StoreAppearancePreviewProperties) {
  const { colors } = useKobbiTheme();
  const themeStyle = buildStoreThemeStyle(store, appearance);
  return (
    <View style={[styles.frame, softShadow(colors.shadow, 'medium'), { backgroundColor: themeStyle.pageColor, borderColor: colors.border }]} testID={`appearance-preview-${appearance.themeTemplate}`}>
      <Text style={[styles.caption, { color: themeStyle.mutedTextColor }]}>Live preview</Text>
      <StoreBanner store={store} themeStyle={themeStyle} />
      {products.length > 0 ? (
        <ProductGrid products={products.slice(0, 4)} cardTheme={themeStyle.productCardTheme} showsStoreName={false} />
      ) : (
        <Text style={[styles.caption, { color: themeStyle.mutedTextColor }]}>Your products will appear here.</Text>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  frame: { marginHorizontal: spacing.small, borderRadius: radii.large, borderWidth: 1, paddingVertical: spacing.large, gap: spacing.large, overflow: 'hidden' },
  caption: { fontSize: 12, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 1, textAlign: 'center' },
});
