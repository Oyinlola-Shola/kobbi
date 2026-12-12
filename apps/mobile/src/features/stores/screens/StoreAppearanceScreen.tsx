import { defaultStoreProductQuery } from '@kobbi/mock-catalog';
import { ScrollView, StyleSheet, View } from 'react-native';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { radii, spacing } from '../../../styles/designTokens';
import { StoreAppearanceEditor } from '../components/StoreAppearanceEditor';

export function StoreAppearanceScreen({ storeSlug }: { storeSlug: string }) {
  const appearanceQuery = useCatalogQuery(async catalogApi => {
    const [store, products] = await Promise.all([catalogApi.getStore(storeSlug), catalogApi.listStoreProducts(storeSlug, defaultStoreProductQuery)]);
    return { store, products };
  }, `store-appearance:${storeSlug}`);

  if (appearanceQuery.status === 'error') {
    return <ErrorScreen errorKind={appearanceQuery.errorKind} onRetry={appearanceQuery.retry} />;
  }
  if (appearanceQuery.status === 'success' && !appearanceQuery.data.store) {
    return <ErrorScreen errorKind="notFound" />;
  }

  return (
    <View style={styles.screen}>
      <ScreenHeader title="Store appearance" />
      {appearanceQuery.status === 'success' && appearanceQuery.data.store ? (
        <StoreAppearanceEditor
          store={appearanceQuery.data.store}
          products={appearanceQuery.data.products}
          initialAppearance={appearanceQuery.data.store.appearance}
        />
      ) : (
        <ScrollView contentContainerStyle={styles.loading} accessibilityLabel="Loading store appearance">
          <SkeletonBlock width="100%" height={150} radius={radii.card} />
          <SkeletonBlock width="100%" height={60} radius={radii.medium} />
          <SkeletonBlock width="100%" height={320} radius={radii.large} />
        </ScrollView>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  loading: { padding: spacing.screenEdge, gap: spacing.large },
});
