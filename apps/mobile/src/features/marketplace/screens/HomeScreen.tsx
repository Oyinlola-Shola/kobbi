import { ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { CategoryPillRail } from '../../../components/marketplace/CategoryPillRail';
import { SearchShortcut } from '../../../components/marketplace/SearchShortcut';
import { CartShortcut } from '../../../components/marketplace/CartShortcut';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { StoreRail } from '../../../components/stores/StoreRail';
import { KobbiWordmark } from '../../../components/ui/KobbiWordmark';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { CategoryProductSwitcher } from '../components/CategoryProductSwitcher';
import { CuratedCollectionsSection } from '../components/CuratedCollectionsSection';
import { HeroCarousel } from '../components/HeroCarousel';
import { HomeSkeleton } from '../components/HomeSkeleton';
import { SpotlightSection } from '../components/SpotlightSection';

export function HomeScreen() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const navigation = useKobbiNavigation();
  const homeQuery = useCatalogQuery(async catalogApi => {
    const [homeFeed, categories] = await Promise.all([catalogApi.getHomeFeed(), catalogApi.listMarketplaceCategories()]);
    return { homeFeed, categories };
  }, 'home');

  if (homeQuery.status === 'error') {
    return <ErrorScreen errorKind={homeQuery.errorKind} onRetry={homeQuery.retry} showsHeader={false} />;
  }

  return (
    <ScrollView style={{ backgroundColor: colors.background }} contentContainerStyle={[styles.content, { paddingTop: insets.top + spacing.small }]} testID="home-screen">
      <View style={styles.header}>
        <View style={styles.topRow}><KobbiWordmark size={30} /><CartShortcut /></View>
        <SearchShortcut />
      </View>
      {homeQuery.status === 'loading' ? (
        <HomeSkeleton />
      ) : (
        <View style={styles.sections}>
          <CategoryPillRail categories={homeQuery.data.categories} />
          <HeroCarousel slides={homeQuery.data.homeFeed.heroSlides} />
          <View>
            <SectionHeader title="Trending stores" subtitle="Independent shops people love right now" />
            <StoreRail stores={homeQuery.data.homeFeed.trendingStores} accessibilityLabel="Trending stores" />
          </View>
          <CategoryProductSwitcher groups={homeQuery.data.homeFeed.categoryProductGroups} />
          {homeQuery.data.homeFeed.categoryStoreRail && <View>
            <SectionHeader
              title={`${homeQuery.data.homeFeed.categoryStoreRail.categoryName} stores`}
              subtitle="Shops for every corner of your space"
              actionLabel={`See all ${homeQuery.data.homeFeed.categoryStoreRail.categoryName}`}
              onPressAction={() => {
                const rail = homeQuery.data.homeFeed.categoryStoreRail;
                if (rail) navigation.navigate({ name: 'Category', categorySlug: rail.categorySlug });
              }}
            />
            <StoreRail stores={homeQuery.data.homeFeed.categoryStoreRail.stores} />
          </View>}
          <SpotlightSection groups={homeQuery.data.homeFeed.spotlightGroups} />
          <CuratedCollectionsSection collections={homeQuery.data.homeFeed.curatedCollections} />
        </View>
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { paddingBottom: spacing.huge * 2 },
  header: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium, paddingBottom: spacing.medium },
  topRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  sections: { gap: spacing.huge, paddingTop: spacing.medium },
});
