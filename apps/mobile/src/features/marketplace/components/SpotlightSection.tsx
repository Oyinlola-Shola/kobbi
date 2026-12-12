import type { SpotlightGroup } from '@kobbi/api-contracts';
import { FlatList, Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii, softShadow, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const spotlightCardWidth = 280;

export function SpotlightSection({ groups }: { groups: SpotlightGroup[] }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  return (
    <View>
      <SectionHeader title="In the spotlight" subtitle="Picked by our curators this week" />
      <FlatList
        horizontal
        data={groups}
        keyExtractor={group => group.curationSlug}
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.content}
        renderItem={({ item: group }) => (
          <PressableScale
            onPress={() => navigation.openHref(group.curationHref)}
            accessibilityRole="link"
            accessibilityLabel={group.curationTitle}
            style={[styles.card, softShadow(colors.shadow), { backgroundColor: colors.surface }]}>
            <View style={styles.cover}>
              <Image source={{ uri: group.curationImageUrl }} style={StyleSheet.absoluteFill} accessibilityIgnoresInvertColors />
              <View style={[StyleSheet.absoluteFill, styles.scrim]} />
              <Text style={styles.title}>{group.curationTitle}</Text>
            </View>
            <View style={styles.thumbnails}>
              {group.products.slice(0, 3).map(product => (
                <View key={product.id} style={[styles.thumbnail, { backgroundColor: colors.mediaWell }]}>
                  <Image source={{ uri: product.imageUrl }} style={styles.thumbnailImage} resizeMode="contain" accessibilityIgnoresInvertColors />
                </View>
              ))}
            </View>
          </PressableScale>
        )}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium, paddingBottom: 12 },
  card: { width: spotlightCardWidth, borderRadius: radii.card, padding: 8, gap: 8 },
  cover: { height: 180, borderRadius: radii.medium, overflow: 'hidden', justifyContent: 'flex-end', padding: spacing.large },
  scrim: { backgroundColor: 'rgba(0, 0, 0, 0.3)' },
  title: { color: '#ffffff', fontSize: 22, fontWeight: '800', letterSpacing: -0.5 },
  thumbnails: { flexDirection: 'row', gap: 8 },
  thumbnail: { flex: 1, aspectRatio: 1, borderRadius: radii.small, alignItems: 'center', justifyContent: 'center' },
  thumbnailImage: { width: '78%', height: '78%' },
});
