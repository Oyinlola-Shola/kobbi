import { ScrollView, StyleSheet, useWindowDimensions } from 'react-native';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { spacing } from '../../../styles/designTokens';
import { CategoryPageContent } from '../components/CategoryPageContent';
import { CategorySkeleton } from '../components/CategorySkeleton';

export function CategoryScreen({ categorySlug }: { categorySlug: string }) {
  const { width } = useWindowDimensions();
  const categoryQuery = useCatalogQuery(catalogApi => catalogApi.getCategoryPage(categorySlug), `category:${categorySlug}`);

  if (categoryQuery.status === 'error') {
    return <ErrorScreen errorKind={categoryQuery.errorKind} onRetry={categoryQuery.retry} />;
  }
  if (categoryQuery.status === 'success' && categoryQuery.data === null) {
    return <ErrorScreen errorKind="notFound" />;
  }

  return (
    <>
      <ScreenHeader title={categoryQuery.status === 'success' ? categoryQuery.data?.category.name : undefined} />
      <ScrollView contentContainerStyle={styles.content} testID="category-screen">
        {categoryQuery.status === 'success' && categoryQuery.data ? <CategoryPageContent page={categoryQuery.data} contentWidth={width} /> : <CategorySkeleton />}
      </ScrollView>
    </>
  );
}

const styles = StyleSheet.create({
  content: { paddingBottom: spacing.huge * 2 },
});
