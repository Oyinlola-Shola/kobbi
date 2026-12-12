import type { StoreWithPreviewProducts } from '@kobbi/api-contracts';
import { Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../app/navigation/NavigationContext';
import { radii, softShadow } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../utils/formatMinorCurrencyAmount';
import { PressableScale } from '../ui/PressableScale';
import { RatingText } from '../ui/RatingText';
import { StoreWordmark } from './StoreWordmark';

type StoreCardProperties = { storeWithProducts: StoreWithPreviewProducts; width: number };

export function StoreCard({ storeWithProducts, width }: StoreCardProperties) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const { store, previewProducts } = storeWithProducts;
  return (
    <PressableScale
      onPress={() => navigation.navigate({ name: 'Store', storeSlug: store.slug })}
      accessibilityRole="link"
      accessibilityLabel={`Visit ${store.name}`}
      style={[styles.card, softShadow(colors.shadow), { width, backgroundColor: store.cardColor }]}>
      <View style={styles.cover}>
        <Image source={{ uri: store.coverImageUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" accessibilityIgnoresInvertColors />
        <View style={[StyleSheet.absoluteFill, styles.scrim]} />
        <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} color="#ffffff" size={22} />
      </View>
      <View style={styles.meta}>
        <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor="rgba(0, 0, 0, 0.62)" />
        <Text numberOfLines={1} style={styles.tagline}>
          {store.tagline}
        </Text>
      </View>
      <View style={styles.previews}>
        {previewProducts.slice(0, 2).map(product => (
          <View key={product.id} style={styles.preview}>
            <Image source={{ uri: product.imageUrl }} style={styles.previewImage} resizeMode="contain" accessibilityIgnoresInvertColors />
            <View style={styles.pricePill}>
              <Text style={styles.priceText}>{formatMinorCurrencyAmount(product.price)}</Text>
            </View>
          </View>
        ))}
      </View>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  card: { borderRadius: radii.card, padding: 8, gap: 8 },
  cover: { height: 132, borderRadius: radii.medium + 2, overflow: 'hidden', alignItems: 'center', justifyContent: 'center', paddingHorizontal: 14 },
  scrim: { backgroundColor: 'rgba(0, 0, 0, 0.28)' },
  meta: { paddingHorizontal: 6, gap: 2, alignItems: 'center' },
  tagline: { fontSize: 12, color: 'rgba(0, 0, 0, 0.6)', fontWeight: '500' },
  previews: { flexDirection: 'row', gap: 8 },
  preview: { flex: 1, aspectRatio: 1, borderRadius: radii.medium, backgroundColor: '#ffffff', overflow: 'hidden', alignItems: 'center', justifyContent: 'center' },
  previewImage: { width: '78%', height: '78%' },
  pricePill: { position: 'absolute', bottom: 6, left: 6, borderRadius: 999, backgroundColor: 'rgba(255, 255, 255, 0.92)', paddingHorizontal: 8, paddingVertical: 3 },
  priceText: { fontSize: 11, fontWeight: '800', color: '#111111', fontVariant: ['tabular-nums'] },
});
