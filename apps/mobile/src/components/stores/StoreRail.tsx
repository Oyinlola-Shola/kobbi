import type { StoreWithPreviewProducts } from '@kobbi/api-contracts';
import { FlatList, ScrollView, StyleSheet, View } from 'react-native';
import { radii, spacing } from '../../styles/designTokens';
import { SkeletonBlock } from '../ui/SkeletonBlock';
import { StoreCard } from './StoreCard';

const storeCardWidth = 236;

export function StoreRail({ stores, accessibilityLabel }: { stores: StoreWithPreviewProducts[]; accessibilityLabel?: string }) {
  return (
    <FlatList
      horizontal
      accessibilityLabel={accessibilityLabel}
      data={stores}
      keyExtractor={storeWithProducts => storeWithProducts.store.slug}
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.content}
      renderItem={({ item }) => <StoreCard storeWithProducts={item} width={storeCardWidth} />}
      initialNumToRender={3}
    />
  );
}

export function StoreRailSkeleton() {
  return (
    <ScrollView horizontal scrollEnabled={false} showsHorizontalScrollIndicator={false} contentContainerStyle={styles.content}>
      {[0, 1].map(placeholderIndex => (
        <View key={placeholderIndex} style={styles.skeletonCard}>
          <SkeletonBlock width={storeCardWidth} height={132} radius={radii.medium} />
          <SkeletonBlock width={120} height={12} radius={6} />
          <SkeletonBlock width={storeCardWidth} height={110} radius={radii.medium} />
        </View>
      ))}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium, paddingBottom: 10 },
  skeletonCard: { gap: 10, alignItems: 'center' },
});
