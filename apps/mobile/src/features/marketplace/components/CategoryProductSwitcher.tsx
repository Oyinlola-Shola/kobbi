import type { CategoryProductGroup } from '@kobbi/api-contracts';
import { useEffect, useRef, useState } from 'react';
import { Animated, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ProductRail } from '../../../components/products/ProductRail';
import { spacing, springConfiguration } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function CategoryProductSwitcher({ groups }: { groups: CategoryProductGroup[] }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const [activeCategorySlug, setActiveCategorySlug] = useState(groups[0]?.categorySlug ?? '');
  const railEntrance = useRef(new Animated.Value(1)).current;
  const activeGroup = groups.find(group => group.categorySlug === activeCategorySlug) ?? groups[0];

  useEffect(() => {
    railEntrance.setValue(0);
    Animated.spring(railEntrance, { ...springConfiguration, toValue: 1 }).start();
  }, [activeCategorySlug, railEntrance]);

  if (!activeGroup) {
    return null;
  }
  const translateX = railEntrance.interpolate({ inputRange: [0, 1], outputRange: [40, 0] });

  return (
    <View style={styles.container}>
      <Text style={[styles.eyebrow, { color: colors.mutedText }]}>Shop by category</Text>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.words}>
        {groups.map(group => {
          const isActive = group.categorySlug === activeGroup.categorySlug;
          return (
            <Pressable
              key={group.categorySlug}
              onPress={() => setActiveCategorySlug(group.categorySlug)}
              onLongPress={() => navigation.navigate({ name: 'Category', categorySlug: group.categorySlug })}
              accessibilityRole="tab"
              accessibilityState={{ selected: isActive }}
              accessibilityLabel={group.categoryName}
              accessibilityHint="Shows products from this category">
              <Text style={[styles.word, { color: isActive ? colors.text : colors.subtleText }]}>{group.categoryName}</Text>
              <View style={[styles.underline, { backgroundColor: isActive ? colors.brand : 'transparent' }]} />
            </Pressable>
          );
        })}
      </ScrollView>
      <Animated.View style={{ opacity: railEntrance, transform: [{ translateX }] }}>
        <ProductRail products={activeGroup.products} accessibilityLabel={`${activeGroup.categoryName} products`} />
      </Animated.View>
      <Pressable
        onPress={() => navigation.navigate({ name: 'Category', categorySlug: activeGroup.categorySlug })}
        accessibilityRole="link"
        style={[styles.seeAll, { backgroundColor: colors.surfaceMuted }]}>
        <Text style={[styles.seeAllText, { color: colors.text }]}>See all in {activeGroup.categoryName}</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: spacing.medium },
  eyebrow: { fontSize: 13, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 1, paddingHorizontal: spacing.screenEdge },
  words: { paddingHorizontal: spacing.screenEdge, gap: spacing.large, alignItems: 'flex-end' },
  word: { fontSize: 34, fontWeight: '800', letterSpacing: -1.2 },
  underline: { height: 5, borderRadius: 3, marginTop: 2, width: 36 },
  seeAll: { alignSelf: 'center', borderRadius: 999, paddingHorizontal: 18, paddingVertical: 10 },
  seeAllText: { fontSize: 14, fontWeight: '700' },
});
