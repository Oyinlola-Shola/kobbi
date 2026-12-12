import { defaultStoreProductQuery } from '@kobbi/mock-catalog';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { radii, spacing } from '../../../styles/designTokens';
import { findMainCategorySlug } from '../api/findMainCategorySlug';
import { StoreAppearanceEditor } from '../components/StoreAppearanceEditor';
import { useEditableStoreAppearance } from '../hooks/useEditableStoreAppearance';

export function StoreAppearanceScreen({ storeSlug }: { storeSlug: string }) {
  const navigation = useKobbiNavigation();
  const editableAppearance = useEditableStoreAppearance(storeSlug);
  const detailsQuery = useCatalogQuery(async catalogApi => {
    const [store, products, categories] = await Promise.all([
      catalogApi.getStore(storeSlug),
      catalogApi.listStoreProducts(storeSlug, defaultStoreProductQuery),
      catalogApi.listMarketplaceCategories(),
    ]);
    const mainCategorySlug = findMainCategorySlug(products);
    const mainCategory = categories.find(category => category.slug === mainCategorySlug);
    return { store, products, mainCategory: mainCategory ? { slug: mainCategory.slug, name: mainCategory.name } : null };
  }, `store-appearance:${storeSlug}`);

  if (editableAppearance.status === 'error') {
    return <ErrorScreen errorKind={editableAppearance.errorKind} onRetry={editableAppearance.retry} />;
  }
  if (detailsQuery.status === 'error') {
    return <ErrorScreen errorKind={detailsQuery.errorKind} onRetry={detailsQuery.retry} />;
  }
  if (detailsQuery.status === 'success' && !detailsQuery.data.store) {
    return <ErrorScreen errorKind="notFound" />;
  }

  return (
    <View style={styles.screen} testID="store-appearance-screen">
      <ScreenHeader title="Store appearance" />
      {editableAppearance.status === 'signInRequired' ? (
        <EmptyState
          iconKind="store"
          title="Sign in to customize your store"
          message="Store owners can change their template and colour theme after signing in."
          actionLabel="Sign in"
          onPressAction={() => navigation.navigate({ name: 'SignIn' })}
        />
      ) : null}
      {editableAppearance.status === 'ownerOnly' ? (
        <EmptyState
          iconKind="warning"
          title="Only the store owner can change its theme"
          message="You can still visit the store and shop as usual."
          actionLabel="Visit store"
          onPressAction={() => navigation.replace({ name: 'Store', storeSlug })}
        />
      ) : null}
      {editableAppearance.status === 'editable' && detailsQuery.status === 'success' && detailsQuery.data.store ? (
        <StoreAppearanceEditor
          store={detailsQuery.data.store}
          products={detailsQuery.data.products}
          mainCategory={detailsQuery.data.mainCategory}
          initialAppearance={editableAppearance.appearance}
        />
      ) : null}
      {editableAppearance.status === 'loading' || (editableAppearance.status === 'editable' && detailsQuery.status === 'loading') ? (
        <ScrollView contentContainerStyle={styles.loading} accessibilityLabel="Loading store appearance">
          <SkeletonBlock width="100%" height={320} radius={radii.large} />
          <SkeletonBlock width="100%" height={150} radius={radii.card} />
          <SkeletonBlock width="100%" height={60} radius={radii.medium} />
        </ScrollView>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  loading: { padding: spacing.screenEdge, gap: spacing.large },
});
