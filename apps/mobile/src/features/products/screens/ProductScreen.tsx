import { ScrollView, StyleSheet, View } from 'react-native';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { ProductGrid } from '../../../components/products/ProductGrid';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { spacing } from '../../../styles/designTokens';
import { ProductDetailSections } from '../components/ProductDetailSections';
import { ProductGallery } from '../components/ProductGallery';
import { ProductPurchasePanel } from '../components/ProductPurchasePanel';
import { ProductSkeleton } from '../components/ProductSkeleton';
import { ProductStoreCard } from '../components/ProductStoreCard';

export function ProductScreen({ storeSlug, productSlug }: { storeSlug: string; productSlug: string }) {
  const productQuery = useCatalogQuery(catalogApi => catalogApi.getProductPage(storeSlug, productSlug), `product:${storeSlug}/${productSlug}`);

  if (productQuery.status === 'error') {
    return <ErrorScreen errorKind={productQuery.errorKind} onRetry={productQuery.retry} />;
  }
  if (productQuery.status === 'success' && productQuery.data === null) {
    return <ErrorScreen errorKind="notFound" />;
  }

  const page = productQuery.status === 'success' ? productQuery.data : null;

  return (
    <View style={styles.screen} testID="product-screen">
      <ScreenHeader title={page?.store.name} />
      <ScrollView contentContainerStyle={styles.content}>
        {page ? (
          <>
            <ProductGallery imageUrls={page.product.galleryImageUrls.length > 0 ? page.product.galleryImageUrls : [page.product.imageUrl]} productTitle={page.product.title} />
            <View style={styles.padded}>
              <ProductPurchasePanel product={page.product} store={page.store} />
            </View>
            <View style={styles.padded}>
              <ProductDetailSections product={page.product} store={page.store} />
            </View>
            <View style={styles.padded}>
              <ProductStoreCard store={page.store} />
            </View>
            {page.recommendations.length > 0 ? (
              <View>
                <SectionHeader title="You might also like" />
                <ProductGrid products={page.recommendations} />
              </View>
            ) : null}
          </>
        ) : (
          <ProductSkeleton />
        )}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { gap: spacing.extraLarge, paddingBottom: spacing.huge * 2 },
  padded: { paddingHorizontal: spacing.screenEdge },
});
