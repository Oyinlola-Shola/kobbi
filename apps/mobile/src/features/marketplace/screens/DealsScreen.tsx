import { ScrollView, StyleSheet, Text } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { ProductGrid } from '../../../components/products/ProductGrid';
import { ProductGridSkeleton } from '../../../components/products/ProductSkeletons';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function DealsScreen() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const dealsQuery = useCatalogQuery(catalogApi => catalogApi.listDeals(), 'deals');

  if (dealsQuery.status === 'error') {
    return <ErrorScreen errorKind={dealsQuery.errorKind} onRetry={dealsQuery.retry} />;
  }

  return (
    <>
      <ScreenHeader title="Deals" />
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={[typography.display, styles.title, { color: colors.text }]}>Deals from stores you will love</Text>
        {dealsQuery.status === 'loading' ? <ProductGridSkeleton /> : null}
        {dealsQuery.status === 'success' && dealsQuery.data.length > 0 ? <ProductGrid products={dealsQuery.data} /> : null}
        {dealsQuery.status === 'success' && dealsQuery.data.length === 0 ? (
          <EmptyState title="No deals right now" message="Stores add new offers often. Check back soon." actionLabel="Explore categories" onPressAction={() => navigation.switchTab('explore')} />
        ) : null}
      </ScrollView>
    </>
  );
}

const styles = StyleSheet.create({
  content: { paddingBottom: spacing.huge * 2, gap: spacing.large },
  title: { paddingHorizontal: spacing.screenEdge },
});
