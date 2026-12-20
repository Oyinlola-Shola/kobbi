import type { CategoryPageData } from '@kobbi/api-contracts';
import { StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ProductGrid } from '../../../components/products/ProductGrid';
import { ProductRail } from '../../../components/products/ProductRail';
import { EmptyState } from '../../../components/shared/EmptyState';
import { StoreCard } from '../../../components/stores/StoreCard';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { mixHexColors } from '@kobbi/mock-catalog';
import { LinkTileRail } from './LinkTileRail';
import { SubcategoryPillRail } from './SubcategoryPillRail';

export function CategoryPageContent({ page, contentWidth }: { page: CategoryPageData; contentWidth: number }) {
  const { colors, isDarkMode } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const hasProducts = page.topRatedProducts.length + page.newThisWeekProducts.length + page.bestsellerProducts.length > 0;
  return (
    <View style={styles.sections}>
      <View style={[styles.hero, { backgroundColor: isDarkMode || !page.category.tileColor ? colors.surfaceMuted : mixHexColors(page.category.tileColor, '#ffffff', 0.14) }]}>
        <Text style={[styles.breadcrumb, { color: colors.mutedText }]}>Home / {page.category.name}</Text>
        <Text accessibilityRole="header" style={[typography.display, styles.centered, { color: colors.text }]}>
          {page.category.name}
        </Text>
      </View>
      {page.subcategoryPills.length > 0 ? <SubcategoryPillRail pills={page.subcategoryPills} /> : null}
      {page.editorialTiles.length > 0 ? <LinkTileRail tiles={page.editorialTiles} accessibilityLabel="Editorial picks" /> : null}
      {hasProducts ? null : (
        <EmptyState iconKind="grid" title="Nothing here yet" message={`Stores have not listed ${page.category.name.toLowerCase()} products yet.`} actionLabel="Explore other categories" onPressAction={() => navigation.switchTab('explore')} />
      )}
      {page.topRatedProducts.length > 0 ? (
        <View>
          <SectionHeader title="Top rated" subtitle="Loved by buyers" />
          <ProductRail products={page.topRatedProducts} />
        </View>
      ) : null}
      {page.newThisWeekProducts.length > 0 ? (
        <View>
          <SectionHeader title="New this week" subtitle="Fresh from the stores" />
          <ProductRail products={page.newThisWeekProducts} />
        </View>
      ) : null}
      {page.collectionTiles.length > 0 ? (
        <View>
          <SectionHeader title="Collections" />
          <LinkTileRail tiles={page.collectionTiles} tileWidth={180} tileHeight={200} />
        </View>
      ) : null}
      {page.spotlightStore ? (
        <View>
          <SectionHeader title="Store in the spotlight" />
          <View style={styles.padded}>
            <StoreCard storeWithProducts={page.spotlightStore} width={contentWidth - spacing.screenEdge * 2} />
          </View>
        </View>
      ) : null}
      {page.bestsellerProducts.length > 0 ? (
        <View>
          <SectionHeader title="Bestsellers" />
          <ProductGrid products={page.bestsellerProducts} />
        </View>
      ) : null}
      {page.curationTiles.length > 0 ? (
        <View>
          <SectionHeader title="You might also like" />
          <LinkTileRail tiles={page.curationTiles} />
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  sections: { gap: spacing.huge },
  hero: { marginHorizontal: spacing.screenEdge, borderRadius: 32, paddingVertical: spacing.huge, paddingHorizontal: spacing.large, alignItems: 'center', gap: spacing.small },
  breadcrumb: { fontSize: 13, fontWeight: '600' },
  centered: { textAlign: 'center' },
  padded: { paddingHorizontal: spacing.screenEdge },
});
