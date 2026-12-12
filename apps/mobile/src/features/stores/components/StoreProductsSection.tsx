import type { StoreProfile, StoreProductQuery } from '@kobbi/api-contracts';
import { defaultStoreProductQuery } from '@kobbi/mock-catalog';
import { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { ProductGrid } from '../../../components/products/ProductGrid';
import { ProductGridSkeleton } from '../../../components/products/ProductSkeletons';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { spacing } from '../../../styles/designTokens';
import type { StoreThemeStyle } from '../api/storeThemeStyle';
import { StoreProductToolbar } from './StoreProductToolbar';

export function StoreProductsSection({ store, themeStyle }: { store: StoreProfile; themeStyle: StoreThemeStyle }) {
  const [query, setQuery] = useState<StoreProductQuery>(defaultStoreProductQuery);
  const serializedQuery = JSON.stringify(query);
  const isDefaultQuery = serializedQuery === JSON.stringify(defaultStoreProductQuery);
  const productsQuery = useCatalogQuery(catalogApi => catalogApi.listStoreProducts(store.slug, query), `store-products:${store.slug}:${serializedQuery}`);
  const hasNoProductsAtAll = productsQuery.status === 'success' && productsQuery.data.length === 0 && isDefaultQuery;

  return (
    <View style={styles.section}>
      {hasNoProductsAtAll ? null : <StoreProductToolbar collections={store.collections} query={query} onChangeQuery={setQuery} themeStyle={themeStyle} />}
      {productsQuery.status === 'loading' ? <ProductGridSkeleton /> : null}
      {productsQuery.status === 'error' ? <ErrorScreen errorKind={productsQuery.errorKind} onRetry={productsQuery.retry} showsHeader={false} /> : null}
      {productsQuery.status === 'success' && productsQuery.data.length > 0 ? (
        <ProductGrid products={productsQuery.data} cardTheme={themeStyle.productCardTheme} showsStoreName={false} />
      ) : null}
      {hasNoProductsAtAll ? (
        <EmptyState iconKind="store" title="No products yet" message={`${store.name} is setting up shop. Follow the store to hear when new products arrive.`} />
      ) : null}
      {productsQuery.status === 'success' && productsQuery.data.length === 0 && !isDefaultQuery ? (
        <EmptyState iconKind="search" title="No matching products" message="Nothing in this store matches these filters." actionLabel="Clear filters" onPressAction={() => setQuery(defaultStoreProductQuery)} />
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  section: { gap: spacing.large },
});
