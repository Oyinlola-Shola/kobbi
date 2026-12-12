import { StyleSheet, View } from 'react-native';
import { ProductRailSkeleton } from '../../../components/products/ProductSkeletons';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { radii, spacing } from '../../../styles/designTokens';

export function CategorySkeleton() {
  return (
    <View style={styles.container} accessibilityLabel="Loading the category">
      <View style={styles.centered}>
        <SkeletonBlock width={200} height={32} radius={16} />
        <SkeletonBlock width={120} height={12} radius={6} />
      </View>
      <View style={styles.row}>
        {[0, 1, 2].map(placeholderIndex => (
          <SkeletonBlock key={placeholderIndex} width={110} height={44} radius={22} />
        ))}
      </View>
      <View style={styles.row}>
        <SkeletonBlock width={300} height={150} radius={radii.card} />
      </View>
      <ProductRailSkeleton />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: spacing.extraLarge, paddingTop: spacing.large },
  centered: { alignItems: 'center', gap: spacing.small },
  row: { flexDirection: 'row', gap: spacing.small, paddingHorizontal: spacing.screenEdge, overflow: 'hidden' },
});
