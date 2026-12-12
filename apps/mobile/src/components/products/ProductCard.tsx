import type { ProductSummary } from '@kobbi/api-contracts';
import { Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../app/navigation/NavigationContext';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { PressableScale } from '../ui/PressableScale';
import { RatingText } from '../ui/RatingText';
import { PriceLine } from './PriceLine';
import { buildDefaultProductCardTheme, type ProductCardTheme } from './productCardTheme';
import { SaveProductButton } from './SaveProductButton';

const transparentColor = 'transparent';

type ProductCardProperties = { product: ProductSummary; width: number; cardTheme?: ProductCardTheme; showsStoreName?: boolean };

export function ProductCard({ product, width, cardTheme, showsStoreName = true }: ProductCardProperties) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const theme = cardTheme ?? buildDefaultProductCardTheme(colors);
  const isFramed = theme.cardStyle !== 'borderless';
  const cardBorderColor = theme.cardStyle === 'framed' ? theme.borderColor : transparentColor;
  return (
    <View style={{ width }}>
      <PressableScale
        onPress={() => navigation.navigate({ name: 'Product', storeSlug: product.storeSlug, productSlug: product.slug })}
        accessibilityLabel={`${product.title} from ${product.storeName}`}
        accessibilityRole="link"
        style={[
          styles.card,
          isFramed && styles.framedCard,
          { borderRadius: theme.cardRadius, backgroundColor: theme.surfaceColor, borderColor: cardBorderColor },
        ]}>
        <View style={[styles.media, { borderRadius: theme.imageRadius, backgroundColor: theme.mediaColor }]}>
          <Image source={{ uri: product.imageUrl }} style={styles.image} resizeMode="contain" accessibilityIgnoresInvertColors />
          {product.discountLabel ? (
            <View style={[styles.badge, { backgroundColor: colors.danger }]}>
              <Text style={styles.badgeText}>{product.discountLabel}</Text>
            </View>
          ) : null}
          {product.isSponsored ? (
            <View style={[styles.sponsored, { backgroundColor: colors.overlay }]}>
              <Text style={styles.badgeText}>Sponsored</Text>
            </View>
          ) : null}
        </View>
        <View style={[styles.details, isFramed && styles.framedDetails]}>
          {showsStoreName ? (
            <Text numberOfLines={1} style={[styles.storeName, { color: theme.mutedTextColor }]}>
              {product.storeName}
            </Text>
          ) : null}
          <Text numberOfLines={2} style={[styles.title, { color: theme.textColor }]}>
            {product.title}
          </Text>
          <RatingText rating={product.rating} reviewCount={product.reviewCount} textColor={theme.mutedTextColor} size={12} />
          <PriceLine price={product.price} compareAtPrice={product.compareAtPrice} textColor={theme.textColor} mutedTextColor={theme.mutedTextColor} />
        </View>
      </PressableScale>
      <View style={styles.save}>
        <SaveProductButton productTitle={product.title} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderWidth: 1, overflow: 'hidden' },
  framedCard: { padding: 6 },
  media: { aspectRatio: 1, overflow: 'hidden', alignItems: 'center', justifyContent: 'center' },
  image: { width: '82%', height: '82%' },
  badge: { position: 'absolute', top: 10, left: 10, borderRadius: 999, paddingHorizontal: 9, paddingVertical: 4 },
  sponsored: { position: 'absolute', bottom: 10, left: 10, borderRadius: 999, paddingHorizontal: 9, paddingVertical: 4 },
  badgeText: { color: '#ffffff', fontSize: 11, fontWeight: '800' },
  details: { paddingTop: 10, gap: 4 },
  framedDetails: { paddingHorizontal: 6, paddingBottom: 8 },
  storeName: { fontSize: 12, fontWeight: '600' },
  title: { fontSize: 14, fontWeight: '600', lineHeight: 19 },
  save: { position: 'absolute', top: 10, right: 10 },
});
