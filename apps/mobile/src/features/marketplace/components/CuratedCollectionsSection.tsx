import type { CuratedCollection } from '@kobbi/api-contracts';
import { FlatList, Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { PressableScale } from '../../../components/ui/PressableScale';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { radii, spacing } from '../../../styles/designTokens';

export function CuratedCollectionsSection({ collections }: { collections: CuratedCollection[] }) {
  const navigation = useKobbiNavigation();
  return (
    <View>
      <SectionHeader title="Curated collections" subtitle="Little edits to start from" />
      <FlatList
        horizontal
        data={collections}
        keyExtractor={collection => collection.slug}
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.content}
        renderItem={({ item: collection }) => (
          <PressableScale onPress={() => navigation.openHref(collection.href)} accessibilityRole="link" accessibilityLabel={collection.title} style={styles.card}>
            <Image source={{ uri: collection.imageUrl }} style={StyleSheet.absoluteFill} accessibilityIgnoresInvertColors />
            <View style={[StyleSheet.absoluteFill, styles.scrim]} />
            <View style={styles.copy}>
              <View style={styles.thumbnails}>
                {collection.thumbnailUrls.map(thumbnailUrl => (
                  <View key={thumbnailUrl} style={styles.thumbnail}>
                    <Image source={{ uri: thumbnailUrl }} style={styles.thumbnailImage} resizeMode="contain" accessibilityIgnoresInvertColors />
                  </View>
                ))}
              </View>
              <Text style={styles.title}>{collection.title}</Text>
              <Text numberOfLines={2} style={styles.description}>
                {collection.description}
              </Text>
            </View>
          </PressableScale>
        )}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
  card: { width: 210, height: 300, borderRadius: radii.card, overflow: 'hidden', justifyContent: 'flex-end' },
  scrim: { backgroundColor: 'rgba(0, 0, 0, 0.32)' },
  copy: { padding: spacing.large, gap: 6 },
  thumbnails: { flexDirection: 'row', gap: 6, marginBottom: 4 },
  thumbnail: { width: 40, height: 40, borderRadius: 14, backgroundColor: '#ffffff', alignItems: 'center', justifyContent: 'center' },
  thumbnailImage: { width: 30, height: 30 },
  title: { color: '#ffffff', fontSize: 20, fontWeight: '800', letterSpacing: -0.4 },
  description: { color: 'rgba(255, 255, 255, 0.88)', fontSize: 13, lineHeight: 18 },
});
