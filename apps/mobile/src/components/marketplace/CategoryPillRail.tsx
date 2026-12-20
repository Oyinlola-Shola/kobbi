import type { MarketplaceCategory } from '@kobbi/api-contracts';
import { FlatList, Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../app/navigation/NavigationContext';
import { spacing } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { mixHexColors } from '@kobbi/mock-catalog';
import { PressableScale } from '../ui/PressableScale';

export function CategoryPillRail({ categories }: { categories: MarketplaceCategory[] }) {
  const { colors, isDarkMode } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  return (
    <FlatList
      horizontal
      accessibilityLabel="Categories"
      data={categories}
      keyExtractor={category => category.slug}
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.content}
      renderItem={({ item: category }) => (
        <PressableScale onPress={() => navigation.openHref(category.href)} accessibilityRole="link" accessibilityLabel={category.name} style={styles.item}>
          <View style={[styles.thumbnail, { backgroundColor: isDarkMode || !category.tileColor ? colors.surfaceMuted : mixHexColors(category.tileColor, '#ffffff', 0.16) }]}>
            {category.thumbnailUrl ? <Image source={{ uri: category.thumbnailUrl }} style={styles.image} resizeMode="contain" accessibilityIgnoresInvertColors /> : null}
          </View>
          <Text numberOfLines={2} style={[styles.label, { color: category.isCampaign ? colors.danger : colors.text }]}>
            {category.name}
          </Text>
        </PressableScale>
      )}
    />
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
  item: { width: 74, alignItems: 'center', gap: 6 },
  thumbnail: { width: 68, height: 68, borderRadius: 34, alignItems: 'center', justifyContent: 'center', overflow: 'hidden' },
  image: { width: 46, height: 46 },
  label: { fontSize: 12, fontWeight: '600', textAlign: 'center' },
});
