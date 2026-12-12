import type { StoreCollection, StoreProductQuery, StoreProductSortOrder } from '@kobbi/api-contracts';
import { useState } from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { ToggleChip } from '../../../components/ui/ToggleChip';
import { spacing } from '../../../styles/designTokens';
import type { StoreThemeStyle } from '../api/storeThemeStyle';

const sortOrderLabels: Record<StoreProductSortOrder, string> = {
  featured: 'Featured',
  newest: 'Newest',
  priceAscending: 'Price: low to high',
  priceDescending: 'Price: high to low',
};

const sortOrders = Object.keys(sortOrderLabels) as StoreProductSortOrder[];

type StoreProductToolbarProperties = {
  collections: StoreCollection[];
  query: StoreProductQuery;
  onChangeQuery: (query: StoreProductQuery) => void;
  themeStyle: StoreThemeStyle;
};

export function StoreProductToolbar({ collections, query, onChangeQuery, themeStyle }: StoreProductToolbarProperties) {
  const [isShowingSortOrders, setIsShowingSortOrders] = useState(false);
  const chipColors = {
    selectedColor: themeStyle.accentColor,
    selectedTextColor: themeStyle.accentContrastColor,
    backgroundColor: themeStyle.chipColor,
    textColor: themeStyle.textColor,
    borderRadius: themeStyle.template.radii.chip,
  };
  const updateQuery = (changes: Partial<StoreProductQuery>) => onChangeQuery({ ...query, ...changes });

  return (
    <View style={styles.toolbar}>
      {collections.length > 0 ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row} accessibilityLabel="Collections">
          <ToggleChip label="All" isSelected={query.collectionSlug === null} onPress={() => updateQuery({ collectionSlug: null })} {...chipColors} />
          {collections.map(collection => (
            <ToggleChip key={collection.slug} label={collection.name} isSelected={query.collectionSlug === collection.slug} onPress={() => updateQuery({ collectionSlug: collection.slug })} {...chipColors} />
          ))}
        </ScrollView>
      ) : null}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row} accessibilityLabel="Filters">
        <ToggleChip label={`Sort: ${sortOrderLabels[query.sortOrder]}`} isSelected={isShowingSortOrders} onPress={() => setIsShowingSortOrders(currentValue => !currentValue)} {...chipColors} />
        <ToggleChip label="On sale" isSelected={query.isOnSaleOnly} onPress={() => updateQuery({ isOnSaleOnly: !query.isOnSaleOnly })} {...chipColors} />
        <ToggleChip label="In stock" isSelected={query.isInStockOnly} onPress={() => updateQuery({ isInStockOnly: !query.isInStockOnly })} {...chipColors} />
      </ScrollView>
      {isShowingSortOrders ? (
        <View style={[styles.sortOptions]} accessibilityLabel="Sort options">
          {sortOrders.map(sortOrder => (
            <ToggleChip
              key={sortOrder}
              label={sortOrderLabels[sortOrder]}
              isSelected={query.sortOrder === sortOrder}
              onPress={() => {
                updateQuery({ sortOrder });
                setIsShowingSortOrders(false);
              }}
              {...chipColors}
            />
          ))}
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  toolbar: { gap: spacing.small },
  row: { paddingHorizontal: spacing.screenEdge, gap: spacing.small },
  sortOptions: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.small, paddingHorizontal: spacing.screenEdge },
});
