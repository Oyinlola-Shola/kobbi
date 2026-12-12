import type { ProductSummary } from '@kobbi/api-contracts';
import { FlatList, StyleSheet } from 'react-native';
import { spacing } from '../../styles/designTokens';
import { ProductCard } from './ProductCard';
import type { ProductCardTheme } from './productCardTheme';

type ProductRailProperties = { products: ProductSummary[]; cardWidth?: number; cardTheme?: ProductCardTheme; accessibilityLabel?: string };

export function ProductRail({ products, cardWidth = 156, cardTheme, accessibilityLabel }: ProductRailProperties) {
  return (
    <FlatList
      horizontal
      accessibilityLabel={accessibilityLabel}
      data={products}
      keyExtractor={product => product.id}
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.content}
      renderItem={({ item }) => <ProductCard product={item} width={cardWidth} cardTheme={cardTheme} />}
      initialNumToRender={4}
    />
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
});
