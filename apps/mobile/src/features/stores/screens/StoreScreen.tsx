import { ScrollView, StyleSheet, View } from 'react-native';
import { useCatalogRevision } from '../../../app/providers/CatalogApiProvider';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { buildStoreThemeStyle } from '../api/storeThemeStyle';
import { CustomizeStoreButton } from '../components/CustomizeStoreButton';
import { StoreBanner } from '../components/StoreBanner';
import { StoreProductsSection } from '../components/StoreProductsSection';
import { StoreSkeleton } from '../components/StoreSkeleton';
import { StoreMessageButton } from '../components/StoreMessageButton';

export function StoreScreen({ storeSlug }: { storeSlug: string }) {
  const { colors } = useKobbiTheme();
  const { catalogRevision } = useCatalogRevision();
  const storeQuery = useCatalogQuery(catalogApi => catalogApi.getStore(storeSlug), `store:${storeSlug}:${catalogRevision}`);

  if (storeQuery.status === 'error') {
    return <ErrorScreen errorKind={storeQuery.errorKind} onRetry={storeQuery.retry} />;
  }
  if (storeQuery.status === 'loading') {
    return (
      <View style={[styles.screen, { backgroundColor: colors.background }]}>
        <ScreenHeader />
        <StoreSkeleton />
      </View>
    );
  }
  const store = storeQuery.data;
  if (!store) {
    return <ErrorScreen errorKind="notFound" />;
  }
  const themeStyle = buildStoreThemeStyle(store.appearance);

  return (
    <View style={[styles.screen, { backgroundColor: themeStyle.pageColor }]} testID={`store-screen-${store.appearance.themeTemplate}`}>
      <ScreenHeader title={store.name} backgroundColor={themeStyle.pageColor} textColor={themeStyle.textColor} trailingAccessory={<CustomizeStoreButton storeSlug={store.slug} />} />
      <ScrollView contentContainerStyle={styles.content}>
        <StoreBanner store={store} themeStyle={themeStyle} />
        <StoreMessageButton storeSlug={store.slug} />
        <StoreProductsSection store={store} themeStyle={themeStyle} />
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { gap: spacing.extraLarge, paddingBottom: spacing.huge * 2 },
});
