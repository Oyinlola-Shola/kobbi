import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PillButton } from '../../../components/ui/PillButton';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { StoreCartCard } from '../components/StoreCartCard';
import { usePricedStoreCarts } from '../hooks/usePricedStoreCarts';

export function CartScreen() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const navigation = useKobbiNavigation();
  const { session } = useAuthenticationSession();
  const { storeCarts, errorKind, retry } = usePricedStoreCarts();

  if (errorKind) {
    return <ErrorScreen errorKind={errorKind} onRetry={retry} showsHeader={false} />;
  }

  return (
    <ScrollView contentContainerStyle={[styles.content, { paddingTop: insets.top + spacing.large }]} testID="cart-screen">
      <Text accessibilityRole="header" style={[typography.display, { color: colors.text }]}>
        Cart
      </Text>
      {storeCarts === null ? (
        <View style={styles.loading} accessibilityLabel="Loading your cart">
          <SkeletonBlock width="100%" height={260} radius={radii.card} />
        </View>
      ) : null}
      {storeCarts !== null && storeCarts.length === 0 ? (
        <EmptyState title="Your cart is empty" message="Add products from any store. Each store keeps its own cart and checkout." actionLabel="Start shopping" onPressAction={() => navigation.switchTab('home')} />
      ) : null}
      {storeCarts !== null && storeCarts.length > 0 ? (
        <>
          {session ? null : (
            <View style={[styles.notice, { backgroundColor: colors.pastelSky }]}>
              <Text style={[styles.noticeText, { color: colors.text }]}>Sign in to see delivery estimates and check out.</Text>
              <PillButton label="Sign in" tone="strong" size="compact" onPress={() => navigation.navigate({ name: 'SignIn' })} />
            </View>
          )}
          <Text style={[styles.escrowNote, { color: colors.mutedText }]}>Each store checks out separately. Your payment is held in escrow until you confirm delivery.</Text>
          {storeCarts.map(storeCart => (
            <StoreCartCard key={storeCart.store.slug} storeCart={storeCart} />
          ))}
        </>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, paddingBottom: spacing.huge * 2, gap: spacing.large },
  loading: { gap: spacing.large },
  notice: { borderRadius: radii.card, padding: spacing.large, gap: spacing.medium, alignItems: 'flex-start' },
  noticeText: { fontSize: 15, fontWeight: '600', lineHeight: 21 },
  escrowNote: { fontSize: 14, lineHeight: 20 },
});
