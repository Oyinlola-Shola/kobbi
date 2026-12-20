import type { CategoryLinkTile } from '@kobbi/api-contracts';
import { FlatList, Image, StyleSheet, Text } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii, softShadow, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function SubcategoryPillRail({ pills }: { pills: CategoryLinkTile[] }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  return (
    <FlatList
      horizontal
      data={pills}
      keyExtractor={(pill, pillIndex) => `${pill.title}-${pillIndex}`}
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.content}
      renderItem={({ item: pill }) => (
        <PressableScale onPress={() => navigation.openHref(pill.href)} accessibilityRole="link" accessibilityLabel={pill.title} style={[styles.pill, softShadow(colors.shadow), { backgroundColor: colors.surface }]}>
          {pill.imageUrl ? <Image source={{ uri: pill.imageUrl }} style={[styles.thumbnail, { backgroundColor: colors.mediaWell }]} resizeMode="contain" accessibilityIgnoresInvertColors /> : null}
          <Text style={[styles.label, { color: colors.text }]}>{pill.title}</Text>
        </PressableScale>
      )}
    />
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.small, paddingVertical: 6 },
  pill: { flexDirection: 'row', alignItems: 'center', gap: 8, borderRadius: radii.pill, paddingVertical: 6, paddingLeft: 6, paddingRight: 16 },
  thumbnail: { width: 34, height: 34, borderRadius: 17 },
  label: { fontSize: 14, fontWeight: '600' },
});
