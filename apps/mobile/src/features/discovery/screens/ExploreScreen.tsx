import { Image, ScrollView, StyleSheet, Text, useWindowDimensions, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PressableScale } from '../../../components/ui/PressableScale';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { tintWithWhite } from '../../../utils/colorContrast';

export function ExploreScreen() {
  const { colors, isDarkMode } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const navigation = useKobbiNavigation();
  const categoriesQuery = useCatalogQuery(catalogApi => catalogApi.listMarketplaceCategories(), 'categories');
  const tileWidth = (width - spacing.screenEdge * 2 - spacing.medium) / 2;

  if (categoriesQuery.status === 'error') {
    return <ErrorScreen errorKind={categoriesQuery.errorKind} onRetry={categoriesQuery.retry} showsHeader={false} />;
  }

  return (
    <ScrollView contentContainerStyle={[styles.content, { paddingTop: insets.top + spacing.large }]} testID="explore-screen">
      <Text accessibilityRole="header" style={[typography.display, { color: colors.text }]}>
        Explore
      </Text>
      <Text style={[typography.body, { color: colors.mutedText }]}>Find stores and products by category.</Text>
      <View style={styles.grid}>
        {categoriesQuery.status === 'loading'
          ? [0, 1, 2, 3, 4, 5].map(placeholderIndex => <SkeletonBlock key={placeholderIndex} width={tileWidth} height={150} radius={radii.card} />)
          : categoriesQuery.data.map(category => (
              <PressableScale
                key={category.slug}
                onPress={() => navigation.openHref(category.href)}
                accessibilityRole="link"
                accessibilityLabel={category.name}
                style={[styles.tile, { width: tileWidth, backgroundColor: isDarkMode ? colors.surfaceMuted : tintWithWhite(category.tileColor, 0.16) }]}>
                <Image source={{ uri: category.thumbnailUrl }} style={styles.image} resizeMode="contain" accessibilityIgnoresInvertColors />
                <Text style={[styles.name, { color: category.isCampaign ? colors.danger : colors.text }]}>{category.name}</Text>
              </PressableScale>
            ))}
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, paddingBottom: spacing.huge * 2, gap: spacing.small },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.medium, marginTop: spacing.large },
  tile: { height: 150, borderRadius: radii.card, padding: spacing.large, justifyContent: 'space-between' },
  image: { width: 70, height: 70, alignSelf: 'flex-end' },
  name: { fontSize: 17, fontWeight: '800', letterSpacing: -0.3 },
});
