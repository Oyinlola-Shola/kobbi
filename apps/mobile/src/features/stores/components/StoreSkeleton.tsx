import { StyleSheet, useWindowDimensions, View } from 'react-native';
import { ProductGridSkeleton } from '../../../components/products/ProductSkeletons';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { radii, spacing } from '../../../styles/designTokens';

export function StoreSkeleton() {
  const { width } = useWindowDimensions();
  return (
    <View style={styles.container} accessibilityLabel="Loading the store">
      <View style={styles.padded}>
        <SkeletonBlock width={width - spacing.medium * 2} height={260} radius={radii.large} />
      </View>
      <View style={styles.chips}>
        {[0, 1, 2].map(placeholderIndex => (
          <SkeletonBlock key={placeholderIndex} width={96} height={40} radius={20} />
        ))}
      </View>
      <ProductGridSkeleton />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: spacing.extraLarge },
  padded: { paddingHorizontal: spacing.medium },
  chips: { flexDirection: 'row', gap: spacing.small, paddingHorizontal: spacing.screenEdge },
});
