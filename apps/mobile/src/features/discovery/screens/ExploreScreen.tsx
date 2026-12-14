import { FlatList, Pressable, ScrollView, StyleSheet, Text, useWindowDimensions, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { CartShortcut } from '../../../components/marketplace/CartShortcut';
import { SearchShortcut } from '../../../components/marketplace/SearchShortcut';
import { ProductCard } from '../../../components/products/ProductCard';
import { EmptyState } from '../../../components/shared/EmptyState';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { useDiscoveryPreferences } from '../api/DiscoveryPreferences';
import { useExploreFeed } from '../hooks/useExploreFeed';

export function ExploreScreen() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const navigation = useKobbiNavigation();
  const categories = useCatalogQuery(api => api.listMarketplaceCategories(), 'categories');
  const feed = useExploreFeed();
  const { followedStoreSlugs, recentSearches, clearSearches } = useDiscoveryPreferences();
  const cardWidth = (width - spacing.screenEdge * 2 - spacing.medium) / 2;

  return (
    <FlatList
      testID="explore-screen"
      data={feed.products}
      numColumns={2}
      keyExtractor={product => product.id}
      renderItem={({ item }) => <ProductCard product={item} width={cardWidth} />}
      columnWrapperStyle={styles.row}
      contentContainerStyle={[styles.content, { paddingTop: insets.top + spacing.small }]}
      onEndReached={feed.loadMore}
      onEndReachedThreshold={0.5}
      ListHeaderComponent={
        <View style={styles.header}>
          <View style={styles.titleRow}>
            <Text accessibilityRole="header" style={[typography.display, { color: colors.text }]}>Explore</Text>
            <CartShortcut />
          </View>
          <SearchShortcut />
          <Text style={[typography.body, { color: colors.mutedText }]}>Discover products from independent stores.</Text>
          {categories.status === 'success' ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.categories}>
              {categories.data.map(category => <Pressable key={category.slug} accessibilityRole="button"
                accessibilityLabel={category.name} onPress={() => navigation.openHref(category.href)}
                style={[styles.chip, { backgroundColor: colors.surfaceMuted }]}>
                <Text style={[styles.chipLabel, { color: colors.text }]}>{category.name}</Text>
              </Pressable>)}
            </ScrollView>
          ) : null}
          {categories.status === 'error' ? <Pressable accessibilityRole="button" onPress={categories.retry}>
            <Text style={{ color: colors.text }}>Categories unavailable. Tap to retry.</Text>
          </Pressable> : null}
          <Text style={[styles.heading, { color: colors.text }]}>For you</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>
            {followedStoreSlugs.length || recentSearches.length
              ? 'Based on stores you follow and searches you submit in this session.'
              : 'Follow stores or submit a search to shape this feed.'}
          </Text>
          {recentSearches.length > 0 ? <Pressable accessibilityRole="button" onPress={clearSearches}>
            <Text style={[styles.clear, { color: colors.brand }]}>Clear search interests</Text>
          </Pressable> : null}
        </View>
      }
      ListEmptyComponent={feed.status === 'loading' ? <View style={styles.row}>
        <SkeletonBlock width={cardWidth} height={220} radius={radii.card} />
        <SkeletonBlock width={cardWidth} height={220} radius={radii.card} />
      </View> : feed.status === 'error' ? <EmptyState iconKind="warning" title="Feed unavailable"
        message="We could not load products. Try again." actionLabel="Try again" onPressAction={feed.retry} />
        : feed.status === 'unavailable' ? <EmptyState iconKind="warning" title="Feed not connected"
          message="Personalized discovery is not available in this environment yet." />
          : <EmptyState iconKind="search" title="No products yet" message="Check back when stores add products." />}
      ListFooterComponent={feed.products.length > 0 && feed.status === 'error' ? <Pressable accessibilityRole="button" onPress={feed.retry}>
        <Text style={[styles.clear, { color: colors.brand }]}>Could not load more. Try again.</Text>
      </Pressable> : feed.status === 'loadingMore' ? <Text style={{ color: colors.mutedText }}>Loading more products...</Text> : undefined}
    />
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, paddingBottom: spacing.huge * 2, gap: spacing.medium },
  header: { gap: spacing.medium, paddingBottom: spacing.small },
  titleRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  categories: { gap: spacing.small },
  chip: { borderRadius: radii.pill, paddingHorizontal: spacing.large, paddingVertical: spacing.medium },
  chipLabel: { fontWeight: '700' },
  heading: { fontSize: 22, fontWeight: '800' },
  caption: { fontSize: 13, lineHeight: 19 },
  clear: { fontWeight: '700', paddingVertical: spacing.small },
  row: { gap: spacing.medium },
});
