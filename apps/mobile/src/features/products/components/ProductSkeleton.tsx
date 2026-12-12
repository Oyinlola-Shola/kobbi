import { StyleSheet, useWindowDimensions, View } from 'react-native';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { radii, spacing } from '../../../styles/designTokens';

export function ProductSkeleton() {
  const { width } = useWindowDimensions();
  const contentWidth = width - spacing.screenEdge * 2;
  return (
    <View style={styles.container} accessibilityLabel="Loading the product">
      <SkeletonBlock width={contentWidth} height={contentWidth} radius={radii.large} />
      <SkeletonBlock width={120} height={14} radius={7} />
      <SkeletonBlock width={contentWidth * 0.8} height={26} radius={13} />
      <SkeletonBlock width={140} height={26} radius={13} />
      <SkeletonBlock width={contentWidth} height={58} radius={29} />
      <SkeletonBlock width={contentWidth} height={58} radius={29} />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { padding: spacing.screenEdge, gap: spacing.medium },
});
