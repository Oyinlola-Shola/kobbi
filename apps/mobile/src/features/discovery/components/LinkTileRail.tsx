import type { CategoryLinkTile } from '@kobbi/api-contracts';
import { FlatList, Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii, spacing } from '../../../styles/designTokens';

type LinkTileRailProperties = { tiles: CategoryLinkTile[]; tileWidth?: number; tileHeight?: number; accessibilityLabel?: string };

export function LinkTileRail({ tiles, tileWidth = 300, tileHeight = 150, accessibilityLabel }: LinkTileRailProperties) {
  const navigation = useKobbiNavigation();
  return (
    <FlatList
      horizontal
      accessibilityLabel={accessibilityLabel}
      data={tiles}
      keyExtractor={(tile, tileIndex) => `${tile.title}-${tileIndex}`}
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.content}
      renderItem={({ item: tile }) => (
        <PressableScale onPress={() => navigation.openHref(tile.href)} accessibilityRole="link" accessibilityLabel={tile.title} style={[styles.tile, { width: tileWidth, height: tileHeight }]}>
          {tile.imageUrl ? <Image source={{ uri: tile.imageUrl }} style={StyleSheet.absoluteFill} accessibilityIgnoresInvertColors /> : null}
          <View style={[StyleSheet.absoluteFill, styles.scrim]} />
          <View style={styles.copy}>
            <Text numberOfLines={2} style={styles.title}>
              {tile.title}
            </Text>
            {tile.description ? (
              <Text numberOfLines={2} style={styles.description}>
                {tile.description}
              </Text>
            ) : null}
          </View>
        </PressableScale>
      )}
    />
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
  tile: { borderRadius: radii.card, overflow: 'hidden', justifyContent: 'flex-end' },
  scrim: { backgroundColor: 'rgba(0, 0, 0, 0.3)' },
  copy: { padding: spacing.large, gap: 4 },
  title: { color: '#ffffff', fontSize: 20, fontWeight: '800', letterSpacing: -0.4 },
  description: { color: 'rgba(255, 255, 255, 0.88)', fontSize: 13 },
});
