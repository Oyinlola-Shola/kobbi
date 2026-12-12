import type { StoreSummary } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { StoreWordmark } from '../../../components/stores/StoreWordmark';
import { PillButton } from '../../../components/ui/PillButton';
import { PressableScale } from '../../../components/ui/PressableScale';
import { RatingText } from '../../../components/ui/RatingText';
import { radii, softShadow, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function ProductStoreCard({ store }: { store: StoreSummary }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const [isFollowing, setIsFollowing] = useState(false);
  return (
    <View style={[styles.card, softShadow(colors.shadow), { backgroundColor: store.cardColor }]}>
      <PressableScale onPress={() => navigation.navigate({ name: 'Store', storeSlug: store.slug })} accessibilityRole="link" accessibilityLabel={`Visit ${store.name}`} style={styles.cover}>
        <Image source={{ uri: store.coverImageUrl }} style={StyleSheet.absoluteFill} accessibilityIgnoresInvertColors />
        <View style={[StyleSheet.absoluteFill, styles.scrim]} />
        <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} color="#ffffff" size={24} />
      </PressableScale>
      <View style={styles.footer}>
        <View style={styles.meta}>
          <Text numberOfLines={1} style={styles.tagline}>
            {store.tagline}
          </Text>
          <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor="rgba(0, 0, 0, 0.6)" />
        </View>
        <PillButton
          label={isFollowing ? 'Following' : 'Follow'}
          tone={isFollowing ? 'soft' : 'strong'}
          size="compact"
          accessibilityLabel={isFollowing ? `Unfollow ${store.name}` : `Follow ${store.name}`}
          onPress={() => setIsFollowing(currentValue => !currentValue)}
        />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderRadius: radii.card, padding: 8, gap: 10 },
  cover: { height: 140, borderRadius: radii.medium + 2, overflow: 'hidden', alignItems: 'center', justifyContent: 'center' },
  scrim: { backgroundColor: 'rgba(0, 0, 0, 0.3)' },
  footer: { flexDirection: 'row', alignItems: 'center', gap: spacing.medium, paddingHorizontal: 8, paddingBottom: 6 },
  meta: { flex: 1, gap: 2 },
  tagline: { fontSize: 13, fontWeight: '600', color: 'rgba(0, 0, 0, 0.72)' },
});
