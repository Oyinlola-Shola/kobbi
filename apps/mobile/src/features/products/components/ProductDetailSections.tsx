import type { ProductDetail, StoreSummary } from '@kobbi/api-contracts';
import { StyleSheet, Text, View } from 'react-native';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { CollapsibleSection } from './CollapsibleSection';
import { ProductReviewsSection } from './ProductReviewsSection';

export function ProductDetailSections({ product, store }: { product: ProductDetail; store: StoreSummary }) {
  const { colors } = useKobbiTheme();
  const bodyTextStyle = [styles.bodyText, { color: colors.mutedText }];
  return (
    <View style={styles.sections}>
      {product.highlights.length > 0 ? (
        <CollapsibleSection title="Highlights" isInitiallyOpen>
          {product.highlights.map(highlight => (
            <View key={highlight} style={styles.highlight}>
              <View style={[styles.bullet, { backgroundColor: colors.brand }]} />
              <Text style={[bodyTextStyle, styles.highlightText]}>{highlight}</Text>
            </View>
          ))}
        </CollapsibleSection>
      ) : null}
      <CollapsibleSection title="Description">
        <Text style={bodyTextStyle}>{product.description}</Text>
      </CollapsibleSection>
      <CollapsibleSection title={`Reviews${product.reviewCount ? ` (${product.reviewCount})` : ''}`}>
        <ProductReviewsSection product={product} />
      </CollapsibleSection>
      <CollapsibleSection title="Delivery & Returns">
        <Text style={bodyTextStyle}>{store.name} ships this order and shares tracking with you in Kobbi.</Text>
        <Text style={bodyTextStyle}>Your payment stays in escrow until you confirm receipt. If something is wrong, report it before confirming and Kobbi will help you resolve it with the store.</Text>
      </CollapsibleSection>
    </View>
  );
}

const styles = StyleSheet.create({
  sections: { gap: spacing.medium },
  bodyText: { fontSize: 15, lineHeight: 22 },
  highlight: { flexDirection: 'row', gap: 10, alignItems: 'flex-start' },
  bullet: { width: 8, height: 8, borderRadius: 4, marginTop: 8 },
  highlightText: { flex: 1 },
});
