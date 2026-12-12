import type { StoreCart } from '@kobbi/api-contracts';
import { Alert, Pressable, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { useCartLineStore } from '../../../app/providers/CartLineStoreProvider';
import { PillButton } from '../../../components/ui/PillButton';
import { RatingText } from '../../../components/ui/RatingText';
import { radii, softShadow, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { CartLineRow } from './CartLineRow';

export function StoreCartCard({ storeCart }: { storeCart: StoreCart }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const cartLineStore = useCartLineStore();
  const { session } = useAuthenticationSession();
  const { store } = storeCart;

  const continueToCheckout = () => {
    if (!session) {
      navigation.navigate({ name: 'SignIn' });
      return;
    }
    Alert.alert('Checkout is coming soon', `Checkout for ${store.name} opens in the next release. Your cart is saved.`);
  };

  return (
    <View style={[styles.card, softShadow(colors.shadow), { backgroundColor: colors.surface }]} testID={`store-cart-${store.slug}`}>
      <View style={styles.header}>
        <Pressable onPress={() => navigation.navigate({ name: 'Store', storeSlug: store.slug })} accessibilityRole="link" style={styles.storeInfo}>
          <View style={[styles.storeBadge, { backgroundColor: store.cardColor }]}>
            <Text style={styles.storeInitial}>{store.name.charAt(0)}</Text>
          </View>
          <View style={styles.storeText}>
            <Text numberOfLines={1} style={[styles.storeName, { color: colors.text }]}>
              {store.name}
            </Text>
            <RatingText rating={store.rating} reviewCount={store.reviewCount} />
          </View>
        </Pressable>
        <Pressable
          onPress={() => cartLineStore.removeStoreProducts(storeCart.lines.map(line => line.product.id))}
          accessibilityRole="button"
          accessibilityLabel={`Remove ${store.name} cart`}
          hitSlop={8}
          style={[styles.removeStore, { backgroundColor: colors.surfaceMuted }]}>
          <Text style={[styles.removeStoreText, { color: colors.mutedText }]}>Remove</Text>
        </Pressable>
      </View>
      <View style={styles.lines}>
        {storeCart.lines.map(line => (
          <CartLineRow key={line.product.id} line={line} />
        ))}
      </View>
      <View style={[styles.subtotal, { borderTopColor: colors.border }]}>
        <Text style={[styles.subtotalLabel, { color: colors.mutedText }]}>
          Subtotal ({storeCart.itemCount} {storeCart.itemCount === 1 ? 'item' : 'items'})
        </Text>
        <Text style={[styles.subtotalValue, { color: colors.text }]}>{formatMinorCurrencyAmount(storeCart.subtotal)}</Text>
      </View>
      <PillButton label="Continue to checkout" onPress={continueToCheckout} accessibilityLabel={`Continue to checkout with ${store.name}`} />
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderRadius: radii.card, padding: spacing.large + 2, gap: spacing.large },
  header: { flexDirection: 'row', alignItems: 'center', gap: spacing.medium },
  storeInfo: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: spacing.medium },
  storeBadge: { width: 44, height: 44, borderRadius: 22, alignItems: 'center', justifyContent: 'center' },
  storeInitial: { fontSize: 18, fontWeight: '800', color: 'rgba(0, 0, 0, 0.7)' },
  storeText: { flex: 1, gap: 2 },
  storeName: { fontSize: 16, fontWeight: '700' },
  removeStore: { borderRadius: 999, paddingHorizontal: 14, paddingVertical: 8 },
  removeStoreText: { fontSize: 13, fontWeight: '600' },
  lines: { gap: spacing.large },
  subtotal: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', borderTopWidth: 1, paddingTop: spacing.medium },
  subtotalLabel: { fontSize: 14, fontWeight: '600' },
  subtotalValue: { fontSize: 18, fontWeight: '800', fontVariant: ['tabular-nums'] },
});
