import type { ProductSummary } from '@kobbi/api-contracts';
import { StyleSheet, useWindowDimensions, View } from 'react-native';
import { spacing } from '../../styles/designTokens';
import { ProductCard } from './ProductCard';
import type { ProductCardTheme } from './productCardTheme';

type ProductGridProperties = { products: ProductSummary[]; cardTheme?: ProductCardTheme; showsStoreName?: boolean };

const columnCount = 2;

export function ProductGrid({ products, cardTheme, showsStoreName }: ProductGridProperties) {
  const { width } = useWindowDimensions();
  const cardWidth = (width - spacing.screenEdge * 2 - spacing.medium * (columnCount - 1)) / columnCount;
  return (
    <View style={styles.grid}>
      {products.map(product => (
        <ProductCard key={product.id} product={product} width={cardWidth} cardTheme={cardTheme} showsStoreName={showsStoreName} />
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  grid: { flexDirection: 'row', flexWrap: 'wrap', paddingHorizontal: spacing.screenEdge, columnGap: spacing.medium, rowGap: spacing.large },
});
