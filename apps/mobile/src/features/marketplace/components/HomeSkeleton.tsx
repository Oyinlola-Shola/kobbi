import { StyleSheet, useWindowDimensions, View } from 'react-native';
import { ProductRailSkeleton } from '../../../components/products/ProductSkeletons';
import { StoreRailSkeleton } from '../../../components/stores/StoreRail';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { radii, spacing } from '../../../styles/designTokens';

export function HomeSkeleton() {
  const { width } = useWindowDimensions();
  return (
    <View style={styles.container} accessibilityLabel="Loading the home page">
      <View style={styles.pills}>
        {[0, 1, 2, 3, 4].map(placeholderIndex => (
          <SkeletonBlock key={placeholderIndex} width={64} height={64} radius={32} />
        ))}
      </View>
      <View style={styles.padded}>
        <SkeletonBlock width={width - spacing.screenEdge * 2} height={380} radius={radii.large} />
      </View>
      <View style={styles.padded}>
        <SkeletonBlock width={180} height={20} radius={10} />
      </View>
      <StoreRailSkeleton />
      <ProductRailSkeleton />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: spacing.extraLarge, paddingTop: spacing.medium },
  pills: { flexDirection: 'row', gap: spacing.medium, paddingHorizontal: spacing.screenEdge, overflow: 'hidden' },
  padded: { paddingHorizontal: spacing.screenEdge },
});
