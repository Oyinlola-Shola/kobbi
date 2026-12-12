import type { StoreColorThemeKey } from '@kobbi/api-contracts';
import { listStoreColorThemesForCategory, storeColorThemeKeys, storeColorThemes } from '@kobbi/mock-catalog';
import { ScrollView, StyleSheet, useWindowDimensions, View } from 'react-native';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { spacing } from '../../../styles/designTokens';
import { ColorThemeOption } from './ColorThemeOption';

type MainCategory = { slug: string; name: string };

type ColorThemePickerProperties = { mainCategory: MainCategory | null; selectedColorTheme: StoreColorThemeKey; onSelectColorTheme: (colorTheme: StoreColorThemeKey) => void };

const recommendedOptionWidth = 220;

export function ColorThemePicker({ mainCategory, selectedColorTheme, onSelectColorTheme }: ColorThemePickerProperties) {
  const { width } = useWindowDimensions();
  const gridOptionWidth = (width - spacing.screenEdge * 2 - spacing.small) / 2;
  const recommendedThemes = mainCategory ? listStoreColorThemesForCategory(mainCategory.slug) : [];
  return (
    <View style={styles.picker}>
      {mainCategory && recommendedThemes.length > 0 ? (
        <View>
          <SectionHeader title={`Recommended for ${mainCategory.name}`} subtitle="Palettes that suit what you sell" />
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.recommendedRow} accessibilityLabel="Recommended colour themes">
            {recommendedThemes.map(colorTheme => (
              <ColorThemeOption
                key={colorTheme.key}
                colorTheme={colorTheme}
                width={recommendedOptionWidth}
                isSelected={colorTheme.key === selectedColorTheme}
                onSelect={() => onSelectColorTheme(colorTheme.key)}
              />
            ))}
          </ScrollView>
        </View>
      ) : null}
      <View>
        <SectionHeader title="All themes" />
        <View style={styles.grid} accessibilityLabel="All colour themes">
          {storeColorThemeKeys.map(colorThemeKey => (
            <ColorThemeOption
              key={colorThemeKey}
              colorTheme={storeColorThemes[colorThemeKey]}
              width={gridOptionWidth}
              isSelected={colorThemeKey === selectedColorTheme}
              onSelect={() => onSelectColorTheme(colorThemeKey)}
            />
          ))}
        </View>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  picker: { gap: spacing.extraLarge },
  recommendedRow: { paddingHorizontal: spacing.screenEdge, gap: spacing.small },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.small, paddingHorizontal: spacing.screenEdge },
});
