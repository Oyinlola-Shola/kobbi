import type { ProductDetail, StoreSummary } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Share, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useCartLineStore } from '../../../app/providers/CartLineStoreProvider';
import { PriceLine } from '../../../components/products/PriceLine';
import { HeartIcon, ShareIcon } from '../../../components/ui/icons/ActionIcons';
import { PillButton } from '../../../components/ui/PillButton';
import { QuantityStepper } from '../../../components/ui/QuantityStepper';
import { RatingText } from '../../../components/ui/RatingText';
import { spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AddToCartButton } from './AddToCartButton';

export function ProductPurchasePanel({ product, store }: { product: ProductDetail; store: StoreSummary }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const cartLineStore = useCartLineStore();
  const [quantity, setQuantity] = useState(1);
  const [isSaved, setIsSaved] = useState(false);

  const buyNow = () => {
    cartLineStore.addProduct(product.id, quantity);
    navigation.switchTab('cart');
  };

  const share = () => Share.share({ title: product.title, message: `${product.title} from ${store.name} on Kobbi` });

  return (
    <View style={styles.panel}>
      <Text onPress={() => navigation.navigate({ name: 'Store', storeSlug: store.slug })} accessibilityRole="link" style={[styles.storeName, { color: colors.brand }]}>
        {store.name}
      </Text>
      <Text accessibilityRole="header" style={[typography.title, { color: colors.text }]}>
        {product.title}
      </Text>
      <RatingText rating={product.rating} reviewCount={product.reviewCount} size={14} />
      {product.demandLabel ? (
        <View style={[styles.demand, { backgroundColor: colors.pastelButter }]}>
          <Text style={[styles.demandText, { color: colors.text }]}>{product.demandLabel}</Text>
        </View>
      ) : null}
      <PriceLine price={product.price} compareAtPrice={product.compareAtPrice} discountLabel={product.discountLabel} size="large" />
      {product.isInStock ? null : <Text style={[styles.stockNote, { color: colors.danger }]}>Out of stock right now. Follow the store to hear when it is back.</Text>}
      <QuantityStepper quantity={quantity} onChangeQuantity={setQuantity} itemLabel={product.title} />
      <AddToCartButton onAddToCart={() => cartLineStore.addProduct(product.id, quantity)} isDisabled={!product.isInStock} />
      <PillButton label="Buy now" tone="strong" size="large" onPress={buyNow} isDisabled={!product.isInStock} testID="buy-now" />
      <View style={styles.secondaryActions}>
        <View style={styles.secondaryAction}>
          <PillButton
            label={isSaved ? 'Saved' : 'Save'}
            tone="soft"
            onPress={() => setIsSaved(currentValue => !currentValue)}
            leadingIcon={<HeartIcon color={isSaved ? colors.danger : colors.text} isFilled={isSaved} cutoutColor={colors.surfaceMuted} size={18} />}
          />
        </View>
        <View style={styles.secondaryAction}>
          <PillButton label="Share" tone="soft" onPress={share} leadingIcon={<ShareIcon color={colors.text} size={18} />} />
        </View>
      </View>
      <View style={[styles.escrowNote, { backgroundColor: colors.brandSoft }]}>
        <Text style={[styles.escrowText, { color: colors.text }]}>Kobbi holds your payment in escrow. {store.name} is paid only after you confirm delivery.</Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  panel: { gap: spacing.medium },
  storeName: { fontSize: 15, fontWeight: '700' },
  demand: { alignSelf: 'flex-start', borderRadius: 999, paddingHorizontal: 12, paddingVertical: 5 },
  demandText: { fontSize: 13, fontWeight: '700' },
  stockNote: { fontSize: 13, fontWeight: '600' },
  secondaryActions: { flexDirection: 'row', gap: spacing.medium },
  secondaryAction: { flex: 1 },
  escrowNote: { borderRadius: 22, padding: spacing.large },
  escrowText: { fontSize: 14, lineHeight: 20, fontWeight: '500' },
});
