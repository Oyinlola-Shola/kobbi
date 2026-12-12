import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { HomeIcon } from '../../../components/ui/icons/NavigationIcons';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AccountMenuRow } from './AccountMenuRow';

export function ManagedStoreRow({ storeSlug }: { storeSlug: string }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const storeQuery = useCatalogQuery(catalogApi => catalogApi.getStore(storeSlug), `managed-store:${storeSlug}`);
  const storeName = storeQuery.status === 'success' && storeQuery.data ? storeQuery.data.name : storeSlug;
  return (
    <AccountMenuRow
      title={`Store appearance: ${storeName}`}
      description="Choose your store template and colour theme"
      iconBackgroundColor={colors.pastelMint}
      icon={<HomeIcon color={colors.text} size={22} />}
      onPress={() => navigation.navigate({ name: 'StoreAppearance', storeSlug })}
    />
  );
}
