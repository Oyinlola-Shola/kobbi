import type { StoreAppearance, StoreSummary, StoreThemeTemplateKey } from '@kobbi/api-contracts';
import { storeThemeTemplateKeys } from '@kobbi/mock-catalog';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { buildStoreThemeStyle } from '../api/storeThemeStyle';

type TemplateGalleryProperties = { store: StoreSummary; appearance: StoreAppearance; onSelectTemplate: (templateKey: StoreThemeTemplateKey) => void };

export function TemplateGallery({ store, appearance, onSelectTemplate }: TemplateGalleryProperties) {
  const { colors } = useKobbiTheme();
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row} accessibilityLabel="Store templates">
      {storeThemeTemplateKeys.map(templateKey => {
        const themeStyle = buildStoreThemeStyle(store, { ...appearance, themeTemplate: templateKey });
        const isSelected = appearance.themeTemplate === templateKey;
        const layout = themeStyle.template.bannerLayout;
        return (
          <PressableScale
            key={templateKey}
            testID={`template-option-${templateKey}`}
            onPress={() => onSelectTemplate(templateKey)}
            accessibilityRole="radio"
            accessibilityLabel={`${themeStyle.template.name} template`}
            accessibilityHint={themeStyle.template.description}
            accessibilityState={{ selected: isSelected }}
            style={[styles.option, { borderColor: isSelected ? colors.brand : colors.border, backgroundColor: colors.surface }]}>
            <View style={[styles.preview, { backgroundColor: themeStyle.pageColor }]}>
              {layout === 'plain' ? (
                <View style={[styles.plainLine, { backgroundColor: themeStyle.textColor }]} />
              ) : (
                <View
                  style={[
                    styles.banner,
                    layout === 'split' && styles.splitBanner,
                    layout === 'fullBleed' && styles.fullBleedBanner,
                    { borderRadius: Math.min(themeStyle.template.radii.card, 14), backgroundColor: layout === 'fullBleed' ? themeStyle.surfaceColor : themeStyle.accentColor },
                  ]}
                />
              )}
              <View style={styles.tiles}>
                {[0, 1].map(tileIndex => (
                  <View key={tileIndex} style={[styles.tile, { borderRadius: Math.min(themeStyle.template.radii.image, 12), backgroundColor: themeStyle.surfaceColor, borderColor: themeStyle.borderColor }]} />
                ))}
              </View>
            </View>
            <Text style={[styles.name, { color: colors.text }]}>{themeStyle.template.name}</Text>
          </PressableScale>
        );
      })}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  row: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
  option: { width: 128, borderRadius: radii.card, borderWidth: 2, padding: 6, gap: 6 },
  preview: { height: 120, borderRadius: radii.medium, padding: 8, gap: 6, overflow: 'hidden' },
  banner: { height: 44 },
  splitBanner: { width: '55%', alignSelf: 'flex-end' },
  fullBleedBanner: { marginHorizontal: -8, marginTop: -8, height: 52 },
  plainLine: { height: 6, width: '50%', alignSelf: 'center', borderRadius: 3, marginVertical: 19 },
  tiles: { flexDirection: 'row', gap: 6, flex: 1 },
  tile: { flex: 1, borderWidth: 1 },
  name: { fontSize: 14, fontWeight: '700', textAlign: 'center', paddingBottom: 4 },
});
