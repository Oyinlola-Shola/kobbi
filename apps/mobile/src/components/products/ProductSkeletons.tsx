import { ScrollView, StyleSheet, useWindowDimensions, View } from 'react-native';
import { radii, spacing } from '../../styles/designTokens';
import { SkeletonBlock } from '../ui/SkeletonBlock';

export function ProductCardSkeleton({ width }: { width: number }) {
  return (
    <View style={[styles.card, { width }]}>
      <SkeletonBlock width={width} height={width} radius={radii.image} />
      <SkeletonBlock width="50%" height={10} radius={5} />
      <SkeletonBlock width="85%" height={12} radius={6} />
      <SkeletonBlock width="40%" height={12} radius={6} />
    </View>
  );
}

export function ProductRailSkeleton({ cardWidth = 156 }: { cardWidth?: number }) {
  return (
    <ScrollView horizontal scrollEnabled={false} showsHorizontalScrollIndicator={false} contentContainerStyle={styles.rail}>
      {[0, 1, 2].map(placeholderIndex => (
        <ProductCardSkeleton key={placeholderIndex} width={cardWidth} />
      ))}
    </ScrollView>
  );
}

export function ProductGridSkeleton({ cardCount = 4 }: { cardCount?: number }) {
  const { width } = useWindowDimensions();
  const cardWidth = (width - spacing.screenEdge * 2 - spacing.medium) / 2;
  return (
    <View style={styles.grid} accessibilityLabel="Loading products">
      {Array.from({ length: cardCount }, (_, placeholderIndex) => (
        <ProductCardSkeleton key={placeholderIndex} width={cardWidth} />
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  card: { gap: 8 },
  rail: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
  grid: { flexDirection: 'row', flexWrap: 'wrap', paddingHorizontal: spacing.screenEdge, columnGap: spacing.medium, rowGap: spacing.large },
});
