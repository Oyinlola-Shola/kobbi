import type { StoreCartLine } from '@kobbi/api-contracts';
import { Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useCartLineStore } from '../../../app/providers/CartLineStoreProvider';
import { PressableScale } from '../../../components/ui/PressableScale';
import { QuantityStepper } from '../../../components/ui/QuantityStepper';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';

export function CartLineRow({ line }: { line: StoreCartLine }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const cartLineStore = useCartLineStore();
  const { product } = line;
  return (
    <View style={styles.row} testID={`cart-line-${product.id}`}>
      <PressableScale
        onPress={() => navigation.navigate({ name: 'Product', storeSlug: product.storeSlug, productSlug: product.slug })}
        accessibilityRole="link"
        accessibilityLabel={product.title}
        style={[styles.thumbnail, { backgroundColor: colors.mediaWell }]}>
        <Image source={{ uri: product.imageUrl }} style={styles.image} resizeMode="contain" accessibilityIgnoresInvertColors />
      </PressableScale>
      <View style={styles.details}>
        <Text numberOfLines={2} style={[styles.title, { color: colors.text }]}>
          {product.title}
        </Text>
        <Text style={[styles.price, { color: colors.text }]}>{formatMinorCurrencyAmount(line.lineTotal)}</Text>
        <QuantityStepper
          quantity={line.quantity}
          itemLabel={product.title}
          onChangeQuantity={quantity => cartLineStore.setQuantity(product.id, quantity)}
          showsRemoveAtMinimum
          onRemove={() => cartLineStore.removeProduct(product.id)}
        />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', gap: spacing.medium },
  thumbnail: { width: 92, height: 92, borderRadius: radii.medium, alignItems: 'center', justifyContent: 'center' },
  image: { width: '80%', height: '80%' },
  details: { flex: 1, gap: 6 },
  title: { fontSize: 15, fontWeight: '600', lineHeight: 20 },
  price: { fontSize: 15, fontWeight: '800', fontVariant: ['tabular-nums'] },
});
